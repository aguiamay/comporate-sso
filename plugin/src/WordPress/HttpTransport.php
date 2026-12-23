<?php
/**
 * PSR-18 adapter for the WordPress HTTP API.
 *
 * @package CorporateSso
 */

namespace CorporateSso\WordPress;

use CorporateSso\Infrastructure\HttpFailure;
use CorporateSso\Infrastructure\LabProfile;
use Nyholm\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/** Restricts outbound traffic to the exact lab endpoints. */
final class HttpTransport implements ClientInterface {
	/**
	 * Send a request via WordPress.
	 *
	 * @param RequestInterface $request Request.
	 * @throws HttpFailure When connection or destination fails.
	 */
	public function sendRequest( RequestInterface $request ): ResponseInterface {
		$url    = (string) $request->getUri();
		$method = $request->getMethod();
		if ( ! in_array( $url, array( LabProfile::DISCOVERY, LabProfile::TOKEN, LabProfile::JWKS ), true ) || ( LabProfile::TOKEN === $url ? 'POST' : 'GET' ) !== $method ) {
			throw new HttpFailure( 'Unapproved OIDC destination.' );
		}
		$response = wp_remote_request(
			$url,
			array(
				'method'              => $method,
				'headers'             => array_map( static fn( array $values ): string => implode( ', ', $values ), $request->getHeaders() ),
				'body'                => (string) $request->getBody(),
				'timeout'             => 3,
				'redirection'         => 0,
				'sslverify'           => true,
				'limit_response_size' => 262144,
			)
		);
		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			throw new HttpFailure( 'OIDC connection failed.' );
		}
		return new Response( 200, array(), wp_remote_retrieve_body( $response ) );
	}
}
