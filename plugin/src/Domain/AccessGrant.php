<?php
/**
 * Authorization snapshot.
 *
 * @package CorporateSso
 */

namespace CorporateSso\Domain;

/** Immutable persisted grant for one project. */
final readonly class AccessGrant {
	/**
	 * Construct snapshot.
	 *
	 * @param int    $user_id WordPress ID.
	 * @param string $scope Scope.
	 * @param bool   $active Active grant.
	 * @param bool   $blocked Identity block.
	 * @param int    $epoch Policy generation.
	 * @param int    $expires Expiration.
	 */
	public function __construct( public int $user_id, public string $scope, public bool $active, public bool $blocked, public int $epoch, public int $expires ) {}

	/**
	 * Evaluate the grant at an explicit instant.
	 *
	 * @param string $scope Requested project.
	 * @param int    $now Current time.
	 */
	public function allows( string $scope, int $now ): bool {
		return $this->active && ! $this->blocked && $this->scope === $scope && $this->expires > $now;
	}
}
