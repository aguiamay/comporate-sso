<?php
/**
 * Application authorization boundary.
 *
 * @package CorporateSso
 */

namespace CorporateSso\Application;

use CorporateSso\Domain\AccessGrant;
use CorporateSso\Domain\Identity;

/** Resolve only an explicitly allowed identity. */
final readonly class Authorization {
	/**
	 * Inject source and scope.
	 *
	 * @param GrantRepository $repository Source.
	 * @param string          $scope Project.
	 */
	public function __construct( private GrantRepository $repository, private string $scope ) {}

	/**
	 * Decide access.
	 *
	 * @param Identity $identity Identity.
	 * @param int      $now Time.
	 */
	public function authorize( Identity $identity, int $now ): ?AccessGrant {
		$grant = $this->repository->for_identity( $identity );
		return $grant && $grant->allows( $this->scope, $now ) ? $grant : null;
	}
}
