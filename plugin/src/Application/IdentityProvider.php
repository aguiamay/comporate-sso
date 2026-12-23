<?php
/**
 * Identity provider boundary.
 *
 * @package CorporateSso
 */

namespace CorporateSso\Application;

use CorporateSso\Domain\Identity;

/** Authentication protocol boundary. */
interface IdentityProvider {
	/**
	 * Create an authorization URL.
	 *
	 * @param LoginTransaction $transaction Transaction.
	 */
	public function authorization_url( LoginTransaction $transaction ): string;

	/**
	 * Authenticate a code against the consumed transaction.
	 *
	 * @param string           $code Authorization code.
	 * @param LoginTransaction $transaction Transaction.
	 */
	public function authenticate( string $code, LoginTransaction $transaction ): Identity;
}
