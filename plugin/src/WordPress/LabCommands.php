<?php
/**
 * Local lifecycle administration via WP-CLI.
 *
 * @package CorporateSso
 */

namespace CorporateSso\WordPress;

use CorporateSso\Domain\Identity;
use CorporateSso\Infrastructure\LabProfile;
use RuntimeException;
use WP_Session_Tokens;
use WP_User;

/** Explicit fixture administration. Access is limited to the local WP-CLI operator. */
final readonly class LabCommands {
	/**
	 * Inject store.
	 *
	 * @param LabStore $store Store.
	 */
	public function __construct( private LabStore $store ) {}

	/**
	 * Install the tables.
	 */
	public function setup(): void {
		$this->store->install();
	}

	/**
	 * Bind a pre-existing unprivileged named fixture to an immutable subject.
	 *
	 * @param int    $user_id User ID.
	 * @param string $subject Subject from the Keycloak administrative record.
	 * @throws RuntimeException On conflicting fixture.
	 */
	public function bind( int $user_id, string $subject ): void {
		$user = get_user_by( 'id', $user_id );
		if ( ! $user instanceof WP_User || ! SessionGuard::eligible( $user ) || ! preg_match( '/\A[a-f0-9-]{36}\z/i', $subject ) || null !== $this->store->for_user( $user_id ) || null !== $this->store->for_identity( new Identity( LabProfile::ISSUER, $subject ) ) ) {
			throw new RuntimeException( 'Invalid or conflicting fixture binding.' );
		}
		// Persist the classification before the binding. A partial failure leaves the account denied.
		update_user_meta( $user_id, SessionGuard::MARKER, '1' );
		if ( '1' !== get_user_meta( $user_id, SessionGuard::MARKER, true ) ) {
			throw new RuntimeException( 'Unable to classify fixture.' );
		}
		$this->store->bind( $user_id, new Identity( LabProfile::ISSUER, $subject ) );
		WP_Session_Tokens::get_instance( $user_id )->destroy_all();
		$this->store->audit( 'binding_created', wp_generate_uuid4(), $user_id );
	}

	/**
	 * Record explicit lifecycle changes then invalidate previous sessions.
	 *
	 * @param int    $user_id User ID.
	 * @param string $action Operation.
	 * @throws RuntimeException On denied operation.
	 */
	public function transition( int $user_id, string $action ): void {
		$user = get_user_by( 'id', $user_id );
		if ( ! $user instanceof WP_User || ! SessionGuard::eligible( $user ) || '1' !== get_user_meta( $user_id, SessionGuard::MARKER, true ) ) {
			throw new RuntimeException( 'Not a managed fixture.' );
		}
		$correlation = wp_generate_uuid4();
		$this->store->transition( $user_id, $action );
		$this->store->audit( 'grant_' . $action, $correlation, $user_id );
		$manager = WP_Session_Tokens::get_instance( $user_id );
		$manager->destroy_all();
		$this->store->audit( $manager->get_all() ? 'session_invalidation_failed' : 'sessions_invalidated', $correlation, $user_id );
	}
}
