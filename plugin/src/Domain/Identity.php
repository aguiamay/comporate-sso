<?php
/**
 * Verified external identity.
 *
 * @package CorporateSso
 */

namespace CorporateSso\Domain;

/** An immutable identity in an explicitly configured organization. */
final readonly class Identity {
	/**
	 * Construct identity.
	 *
	 * @param string $issuer Issuer.
	 * @param string $subject Subject.
	 */
	public function __construct( public string $issuer, public string $subject ) {}
}
