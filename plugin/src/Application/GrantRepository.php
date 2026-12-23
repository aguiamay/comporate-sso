<?php
/**
 * Grant lookup boundary.
 *
 * @package CorporateSso
 */

namespace CorporateSso\Application;

use CorporateSso\Domain\AccessGrant;
use CorporateSso\Domain\Identity;

/** Durable authorization source. */
interface GrantRepository {
	/**
	 * Find a grant by verified identity.
	 *
	 * @param Identity $identity Verified identity.
	 */
	public function for_identity( Identity $identity ): ?AccessGrant;
	/**
	 * Find a grant by local ID.
	 *
	 * @param int $user_id Local user ID.
	 */
	public function for_user( int $user_id ): ?AccessGrant;
}
