<?php
/**
 * OIDC library contract with ephemeral keys and in-memory HTTP.
 *
 * @package CorporateSso
 */

namespace CorporateSso\Tests\Contract;

// phpcs:disable WordPress.WP.AlternativeFunctions.json_encode_json_encode, WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Contract suite must run independently of WordPress.

use CorporateSso\Application\LoginTransaction;
use CorporateSso\Infrastructure\LabProfile;
use CorporateSso\Infrastructure\OidcClient;
use Jose\Component\Core\AlgorithmManager;
use Jose\Component\KeyManagement\JWKFactory;
use Jose\Component\Signature\Algorithm\RS256;
use Jose\Component\Signature\Algorithm\RS384;
use Jose\Component\Signature\JWSBuilder;
use Jose\Component\Signature\Serializer\CompactSerializer;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

/** Contract tests of the pinned library and integration. */
final class OidcContractTest extends TestCase {
	/**
	 * Build a mock OIDC server using an ephemeral RSA key.
	 *
	 * @param LoginTransaction    $transaction Transaction.
	 * @param array<string,mixed> $overrides Claims to replace.
	 * @param string              $mode Token variation.
	 */
	private function adapter( LoginTransaction $transaction, array $overrides = array(), string $mode = 'valid' ): OidcClient {
		$key    = JWKFactory::createRSAKey(
			2048,
			array(
				'kid' => 'fixture',
				'use' => 'sig',
				'alg' => 'rs384' === $mode ? 'RS384' : 'RS256',
			) 
		);
		$claims = array_replace(
			array(
				'iss'   => LabProfile::ISSUER,
				'sub'   => 'fixture-subject',
				'aud'   => LabProfile::CLIENT,
				'iat'   => time(),
				'exp'   => time() + 60,
				'nonce' => $transaction->nonce,
			),
			$overrides
		);
		if ( 'missing_nonce' === $mode ) {
			unset( $claims['nonce'] );
		}
		$signing_key = 'wrong_signature' === $mode ? JWKFactory::createRSAKey( 2048 ) : $key;
		$algorithm   = 'rs384' === $mode ? new RS384() : new RS256();
		$jwt         = ( new CompactSerializer() )->serialize(
			( new JWSBuilder( new AlgorithmManager( array( $algorithm ) ) ) )->create()->withPayload( json_encode( $claims, JSON_THROW_ON_ERROR ) )->addSignature(
				$signing_key,
				array(
					'alg' => $algorithm->name(),
					'kid' => 'fixture',
				) 
			)->build() 
		);
		if ( 'none' === $mode ) {
			$jwt = rtrim( strtr( base64_encode( '{"alg":"none"}' ), '+/', '-_' ), '=' ) . '.' . explode( '.', $jwt )[1] . '.';
		}
		$metadata = array(
			'issuer'                                => LabProfile::ISSUER,
			'authorization_endpoint'                => LabProfile::AUTHORIZATION,
			'token_endpoint'                        => LabProfile::TOKEN,
			'jwks_uri'                              => LabProfile::JWKS,
			'code_challenge_methods_supported'      => array( 'S256' ),
			'id_token_signing_alg_values_supported' => array( 'RS256' ),
			'token_endpoint_auth_methods_supported' => array( 'client_secret_basic' ),
			'response_types_supported'              => array( 'code' ),
			'response_modes_supported'              => array( 'form_post' ),
		);
		if ( 'foreign_discovery' === $mode ) {
			$metadata['issuer'] = 'https://unexpected.invalid';
		}
		$jwks_requests = 0;
		$http          = $this->createStub( ClientInterface::class );
		$http->method( 'sendRequest' )->willReturnCallback(
			static function ( RequestInterface $request ) use ( $metadata, $key, $jwt, $mode, $transaction, &$jwks_requests ): ResponseInterface {
				switch ( (string) $request->getUri() ) {
					case LabProfile::DISCOVERY:
						return new Response( 200, array(), json_encode( $metadata, JSON_THROW_ON_ERROR ) );
					case LabProfile::TOKEN:
						parse_str( (string) $request->getBody(), $body );
						self::assertSame( 'POST', $request->getMethod() );
						self::assertSame( 'Basic ' . base64_encode( LabProfile::CLIENT . ':fixture-secret' ), $request->getHeaderLine( 'Authorization' ) );
						self::assertSame( $transaction->verifier, $body['code_verifier'] );
						self::assertSame( LabProfile::REDIRECT, $body['redirect_uri'] );
						return new Response( 200, array(), json_encode( 'missing_token' === $mode ? array( 'access_token' => 'fixture' ) : array( 'id_token' => $jwt ), JSON_THROW_ON_ERROR ) );
					case LabProfile::JWKS:
						++$jwks_requests;
						if ( 'rotation' === $mode && 1 === $jwks_requests ) {
							return new Response( 200, array(), '{"keys":[]}' );
						}
						if ( 'unavailable_jwks' === $mode ) {
							throw new \CorporateSso\Infrastructure\HttpFailure( 'Fixture outage.' );
						}
						return new Response( 200, array(), json_encode( array( 'keys' => array( $key->toPublic()->all() ) ), JSON_THROW_ON_ERROR ) );
					default:
						throw new RuntimeException( 'Unexpected URL' );
				}
			}
		);
		return new OidcClient( $http, 'fixture-secret' );
	}

	/** Valid code flow sends confidential auth and the matching verifier. */
	public function test_valid_code_flow(): void {
		$transaction = LoginTransaction::create();
		$adapter     = $this->adapter( $transaction );
		$url         = $adapter->authorization_url( $transaction );
		parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $params );
		self::assertSame( 'S256', $params['code_challenge_method'] );
		self::assertSame( $transaction->challenge(), $params['code_challenge'] );
		self::assertSame( $transaction->state, $params['state'] );
		self::assertSame( 'fixture-subject', $adapter->authenticate( 'fixture-code', $transaction )->subject );
	}

	/** A missing key ID triggers a fresh JWKS read. */
	public function test_key_rotation(): void {
		$transaction = LoginTransaction::create();
		self::assertSame( 'fixture-subject', $this->adapter( $transaction, array(), 'rotation' )->authenticate( 'fixture-code', $transaction )->subject );
	}

	/**
	 * Invalid identity and metadata cannot cross the adapter boundary.
	 *
	 * @throws \PHPUnit\Framework\Exception When an assertion fails.
	 */
	public function test_invalid_tokens_are_denied(): void {
		$transaction = LoginTransaction::create();
		foreach ( array( array( 'iss' => 'https://wrong.invalid' ), array( 'aud' => 'other' ), array( 'nonce' => 'wrong' ), array( 'exp' => time() - 60 ), array( 'sub' => '' ), array( 'iat' => time() + 600 ) ) as $claims ) {
			$adapter = $this->adapter( $transaction, $claims );
			try {
				$adapter->authenticate( 'code', $transaction );
			} catch ( \PHPUnit\Framework\Exception $exception ) {
				throw $exception;
			} catch ( \Exception $exception ) {
				self::assertNotEmpty( get_class( $exception ) );
				continue;
			}
			self::fail( 'Invalid claim accepted.' );
		}
		foreach ( array( 'none', 'rs384', 'wrong_signature', 'missing_nonce', 'missing_token', 'foreign_discovery', 'unavailable_jwks' ) as $mode ) {
			$adapter = $this->adapter( $transaction, array(), $mode );
			try {
				$adapter->authenticate( 'code', $transaction );
			} catch ( \PHPUnit\Framework\Exception $exception ) {
				throw $exception;
			} catch ( \Exception $exception ) {
				self::assertNotEmpty( get_class( $exception ) );
				continue;
			}
			self::fail( 'Invalid token accepted.' );
		}
	}
}
