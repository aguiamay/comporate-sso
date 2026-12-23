<?php
/**
 * Server-side login transaction.
 *
 * @package CorporateSso
 */

namespace CorporateSso\Application;

/** One short-lived authorization attempt. */
final readonly class LoginTransaction {
	/**
	 * Initialize a transaction.
	 *
	 * @param string $state State.
	 * @param string $nonce Nonce.
	 * @param string $verifier PKCE verifier.
	 */
	public function __construct( public string $state, public string $nonce, public string $verifier ) {}

	/** Generate independent random values for the protocol. */
	public static function create(): self {
		return new self( bin2hex( random_bytes( 32 ) ), bin2hex( random_bytes( 32 ) ), bin2hex( random_bytes( 32 ) ) );
	}

	/** RFC 7636 S256 challenge. */
	public function challenge(): string {
		return rtrim( strtr( base64_encode( hash( 'sha256', $this->verifier, true ) ), '+/', '-_' ), '=' );
	}
}
