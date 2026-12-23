<?php
/**
 * Facile-it OIDC adapter.
 *
 * @package CorporateSso
 */

namespace CorporateSso\Infrastructure;

use CorporateSso\Application\IdentityProvider;
use CorporateSso\Application\LoginTransaction;
use CorporateSso\Domain\Identity;
use Facile\JoseVerifier\JWK\JwksProviderBuilder;
use Facile\OpenIDClient\Client\ClientBuilder;
use Facile\OpenIDClient\Client\ClientInterface as OidcClientInterface;
use Facile\OpenIDClient\Client\Metadata\ClientMetadata;
use Facile\OpenIDClient\Issuer\Issuer;
use Facile\OpenIDClient\Issuer\Metadata\IssuerMetadata;
use Facile\OpenIDClient\Service\AuthorizationService;
use Facile\OpenIDClient\Service\Builder\AuthorizationServiceBuilder;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Client\ClientInterface;
use RuntimeException;

/** Uses the library for token exchange and cryptographic verification. */
final class OidcClient implements IdentityProvider {
	/**
	 * Construct the adapter with an explicit transport.
	 *
	 * @param ClientInterface $http HTTP transport.
	 * @param string          $secret Local client secret.
	 */
	public function __construct( private readonly ClientInterface $http, private readonly string $secret ) {}

	/**
	 * Construct client from pinned discovery metadata.
	 *
	 * @throws RuntimeException When discovery is untrusted.
	 */
	private function client(): OidcClientInterface {
		if ( '' === $this->secret ) {
			throw new RuntimeException( 'Local OIDC configuration unavailable.' );
		}
		$factory  = new Psr17Factory();
		$response = $this->http->sendRequest( $factory->createRequest( 'GET', LabProfile::DISCOVERY ) );
		$metadata = json_decode( (string) $response->getBody(), true, 32, JSON_THROW_ON_ERROR );
		if ( 200 !== $response->getStatusCode() || ! is_array( $metadata ) || LabProfile::ISSUER !== ( $metadata['issuer'] ?? null ) || LabProfile::AUTHORIZATION !== ( $metadata['authorization_endpoint'] ?? null ) || LabProfile::TOKEN !== ( $metadata['token_endpoint'] ?? null ) || LabProfile::JWKS !== ( $metadata['jwks_uri'] ?? null ) ) {
			throw new RuntimeException( 'Untrusted discovery metadata.' );
		}
		foreach ( array(
			'code_challenge_methods_supported'      => 'S256',
			'id_token_signing_alg_values_supported' => 'RS256',
			'token_endpoint_auth_methods_supported' => 'client_secret_basic',
			'response_types_supported'              => 'code',
			'response_modes_supported'              => 'form_post',
		) as $key => $expected ) {
			if ( ! is_array( $metadata[ $key ] ?? null ) || ! in_array( $expected, $metadata[ $key ], true ) ) {
				throw new RuntimeException( 'Required OIDC profile unavailable.' );
			}
		}
		$jwks = ( new JwksProviderBuilder() )->withJwksUri( LabProfile::JWKS )->withHttpClient( $this->http )->withRequestFactory( $factory )->build();
		return ( new ClientBuilder() )->setIssuer( new Issuer( IssuerMetadata::fromArray( $metadata ), $jwks ) )->setHttpClient( $this->http )->setClientMetadata(
			new ClientMetadata(
				LabProfile::CLIENT,
				array(
					'client_secret'                => $this->secret,
					'redirect_uris'                => array( LabProfile::REDIRECT ),
					'response_types'               => array( 'code' ),
					'token_endpoint_auth_method'   => 'client_secret_basic',
					'id_token_signed_response_alg' => 'RS256',
				)
			)
		)->build();
	}

	/** Create the library service using the same transport. */
	private function service(): AuthorizationService {
		$builder = new AuthorizationServiceBuilder();
		$builder->setHttpClient( $this->http )->setRequestFactory( new Psr17Factory() );
		return $builder->build();
	}

	/**
	 * Start code flow.
	 *
	 * @param LoginTransaction $transaction Transaction.
	 */
	public function authorization_url( LoginTransaction $transaction ): string {
		return $this->service()->getAuthorizationUri(
			$this->client(),
			array(
				'state'                 => $transaction->state,
				'nonce'                 => $transaction->nonce,
				'code_challenge'        => $transaction->challenge(),
				'code_challenge_method' => 'S256',
				'response_type'         => 'code',
				'response_mode'         => 'form_post',
				'scope'                 => 'openid',
			)
		);
	}

	/**
	 * Exchange and validate an authorization code.
	 *
	 * @param string           $code Code.
	 * @param LoginTransaction $transaction Consumed transaction.
	 * @throws RuntimeException When verified claims are incomplete.
	 */
	public function authenticate( string $code, LoginTransaction $transaction ): Identity {
		$session = new \Facile\OpenIDClient\Session\AuthSession();
		$session->setState( $transaction->state );
		$session->setNonce( $transaction->nonce );
		$session->setCodeVerifier( $transaction->verifier );
		// @phpstan-ignore argument.type (Upstream Psalm array intersection is inferred as empty by PHPStan.)
		$tokens = $this->service()->callback( $this->client(), array( 'code' => $code ), LabProfile::REDIRECT, $session );
		/**
		 * Verified ID token claims beyond the library PHPDoc.
		 *
		 * @var array<string,mixed> $claims
		 */
		$claims = $tokens->claims();
		// The library checks nonce when present. Require it explicitly, plus a single audience and nonempty subject.
		if ( ! $tokens->getIdToken() || ( $claims['nonce'] ?? null ) !== $transaction->nonce || ! in_array( $claims['aud'] ?? null, array( LabProfile::CLIENT, array( LabProfile::CLIENT ) ), true ) || ( isset( $claims['azp'] ) && LabProfile::CLIENT !== $claims['azp'] ) || ! is_string( $claims['sub'] ?? null ) || '' === $claims['sub'] || strlen( $claims['sub'] ) > 255 || ! is_int( $claims['iat'] ?? null ) || ! is_int( $claims['exp'] ?? null ) || $claims['iat'] < time() - 300 || $claims['exp'] <= time() ) {
			throw new RuntimeException( 'Required verified identity claims unavailable.' );
		}
		return new Identity( LabProfile::ISSUER, $claims['sub'] );
	}
}
