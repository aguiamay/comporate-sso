<?php
/**
 * WordPress authorization enforcement.
 *
 * @package CorporateSso
 */

namespace CorporateSso\WordPress;

use CorporateSso\Application\GrantRepository;
use CorporateSso\Domain\AccessGrant;
use CorporateSso\Infrastructure\LabProfile;
use WP_Error;
use WP_Session_Tokens;
use WP_User;

/** Preserves independent accounts and enforces the durable generation for managed users. */
final readonly class SessionGuard {
	public const MARKER = '_corporate_sso_lab_managed';

	/**
	 * Inject the authorization source.
	 *
	 * @param GrantRepository $store Source.
	 */
	public function __construct( private GrantRepository $store ) {}

	/** Attach enforcement to WordPress entrypoints. */
	public function register(): void {
		add_filter( 'authenticate', array( $this, 'native_login' ), PHP_INT_MAX );
		add_filter( 'determine_current_user', array( $this, 'current_user' ), PHP_INT_MAX );
		add_filter( 'wp_is_application_passwords_available_for_user', array( $this, 'application_passwords' ), PHP_INT_MAX, 2 );
		add_filter( 'allow_password_reset', array( $this, 'password_reset' ), PHP_INT_MAX, 2 );
	}

	/**
	 * Determine if a user is explicitly managed.
	 *
	 * @param int $user_id User ID.
	 */
	public function managed( int $user_id ): bool {
		return '1' === get_user_meta( $user_id, self::MARKER, true ) || null !== $this->store->for_user( $user_id );
	}

	/**
	 * Only an unprivileged fixture account may receive a session.
	 *
	 * @param WP_User $user User.
	 */
	public static function eligible( WP_User $user ): bool {
		return str_starts_with( $user->user_login, 'sso-lab-' ) && array( 'subscriber' => true ) === $user->caps;
	}

	/**
	 * Reject native authentication for managed identities.
	 *
	 * @param mixed $user Authentication result.
	 */
	public function native_login( mixed $user ): mixed {
		return $user instanceof WP_User && $this->managed( $user->ID ) ? new WP_Error( 'corporate_sso_required', 'Use o SSO de laboratório.' ) : $user;
	}

	/**
	 * Reject stale or alternate sessions on every new request.
	 *
	 * @param mixed $user_id Resolved user ID.
	 */
	public function current_user( mixed $user_id ): mixed {
		if ( ! $user_id || ! $this->managed( (int) $user_id ) ) {
			return $user_id;
		}
		$grant   = $this->store->for_user( (int) $user_id );
		$user    = get_user_by( 'id', (int) $user_id );
		$token   = wp_get_session_token();
		$session = WP_Session_Tokens::get_instance( (int) $user_id )->get( $token );
		return $grant && $grant->allows( LabProfile::SCOPE, time() ) && $user instanceof WP_User && self::eligible( $user ) && is_array( $session ) && ( $session['corporate_sso_epoch'] ?? null ) === $grant->epoch ? $user_id : 0;
	}

	/**
	 * Disable application passwords for managed identities.
	 *
	 * @param bool    $available Availability.
	 * @param WP_User $user User.
	 */
	public function application_passwords( bool $available, WP_User $user ): bool {
		return $available && ! $this->managed( $user->ID );
	}

	/**
	 * Disable password reset for managed identities.
	 *
	 * @param mixed $allowed Existing decision.
	 * @param int   $user_id User ID.
	 */
	public function password_reset( mixed $allowed, int $user_id ): mixed {
		return $this->managed( $user_id ) ? false : $allowed;
	}

	/**
	 * Create a session bound to the authorized generation, then recheck the durable state.
	 *
	 * @param AccessGrant $grant Grant.
	 */
	public function issue( AccessGrant $grant ): bool {
		$user = get_user_by( 'id', $grant->user_id );
		if ( ! $user instanceof WP_User || ! self::eligible( $user ) || ! $grant->allows( LabProfile::SCOPE, time() ) ) {
			return false;
		}
		$manager = WP_Session_Tokens::get_instance( $grant->user_id );
		$token   = $manager->create( $grant->expires );
		$session = $manager->get( $token );
		if ( ! is_array( $session ) ) {
			return false;
		}
		$session['corporate_sso_epoch'] = $grant->epoch;
		$manager->update( $token, $session );
		$current = $this->store->for_user( $grant->user_id );
		if ( ! $current || $current->epoch !== $grant->epoch || ! $current->allows( LabProfile::SCOPE, time() ) ) {
			$manager->destroy( $token );
			return false;
		}
		wp_clear_auth_cookie();
		wp_set_current_user( $grant->user_id );
		wp_set_auth_cookie( $grant->user_id, false, true, $token );
		do_action( 'wp_login', $user->user_login, $user );
		return true;
	}
}
