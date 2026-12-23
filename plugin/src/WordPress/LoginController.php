<?php
/**
 * Local login UI and callback routes.
 *
 * @package CorporateSso
 */

namespace CorporateSso\WordPress;

use CorporateSso\Application\Authorization;
use CorporateSso\Application\IdentityProvider;
use CorporateSso\Application\LoginTransaction;
use CorporateSso\Infrastructure\LabProfile;
use Throwable;

/** WordPress login controller. */
final readonly class LoginController {
	private const COOKIE = '__Host-corporate-sso-lab';

	/**
	 * Inject use case and boundary adapters.
	 *
	 * @param IdentityProvider $provider Identity provider.
	 * @param Authorization    $authorization Authorization.
	 * @param LabStore         $store Transactions.
	 * @param SessionGuard     $sessions Sessions.
	 */
	public function __construct( private IdentityProvider $provider, private Authorization $authorization, private LabStore $store, private SessionGuard $sessions ) {}

	/** Register routes and login button. */
	public function register(): void {
		add_action( 'login_form', array( $this, 'button' ) );
		add_action( 'login_form_corporate_sso', array( $this, 'start' ) );
		add_action( 'init', array( $this, 'callback' ) );
		add_filter( 'login_message', array( $this, 'message' ) );
	}

	/** Render the lab login link. */
	public function button(): void {
		echo '<p><a class="button button-secondary" href="' . esc_url( wp_login_url() . '?action=corporate_sso' ) . '">Entrar com SSO</a></p>';
	}

	/**
	 * Show generic outcomes without provider errors.
	 *
	 * @param string $message Existing login message.
	 */
	public function message( string $message ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only presentation flag.
		if ( isset( $_GET['corporate_sso_denied'] ) ) {
			$message .= '<p class="message">Acesso SSO negado ou indisponível. Tente novamente ou use sua conta independente.</p>';
		}
		return $message;
	}

	/**
	 * Read only opaque hex browser binding.
	 */
	private function browser(): string {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPressVIPMinimum.Variables.RestrictedVariables.cache_constraints___COOKIE -- Exact opaque value validated by regex.
		$value = isset( $_COOKIE[ self::COOKIE ] ) && is_string( $_COOKIE[ self::COOKIE ] ) ? wp_unslash( $_COOKIE[ self::COOKIE ] ) : '';
		return preg_match( '/\A[a-f0-9]{64}\z/', $value ) ? $value : '';
	}

	/**
	 * Begin a new authorization attempt.
	 *
	 * @throws \RuntimeException When binding fails.
	 */
	public function start(): void {
		nocache_headers();
		if ( ! is_ssl() || ( defined( 'SAVEQUERIES' ) && constant( 'SAVEQUERIES' ) ) ) {
			$this->deny();
		}
		$correlation = wp_generate_uuid4();
		try {
			$browser = $this->browser();
			if ( '' === $browser ) {
				$browser = bin2hex( random_bytes( 32 ) );
			}
			// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.cookies_setcookie -- This is a non-cacheable login endpoint and a Secure HttpOnly binding.
			if ( ! setcookie(
				self::COOKIE,
				$browser,
				array(
					'expires'  => time() + 600,
					'path'     => '/',
					'secure'   => true,
					'httponly' => true,
					'samesite' => 'None',
				) 
			) ) {
				throw new \RuntimeException( 'Browser binding unavailable.' );
			}
			$transaction = LoginTransaction::create();
			$url         = $this->provider->authorization_url( $transaction );
			$this->store->store( $transaction, $browser );
			// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- The provider pins the exact authorization endpoint.
			wp_redirect( $url );
			exit;
		} catch ( Throwable $exception ) {
			$this->store->audit( 'integration_failure', $correlation );
			$this->deny();
		}
	}

	/**
	 * Handle the fixed local redirect URI.
	 *
	 * @throws \RuntimeException When response is invalid.
	 */
	public function callback(): void {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Exact route comparison, never reflected.
		$path = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : null;
		if ( '/sso-lab/callback' !== $path ) {
			return;
		}
		nocache_headers();
		header( 'Referrer-Policy: no-referrer' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Exact method comparison, never reflected.
		if ( ! is_ssl() || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ( defined( 'SAVEQUERIES' ) && constant( 'SAVEQUERIES' ) ) ) {
			$this->deny();
		}
		$correlation = wp_generate_uuid4();
		try {
			// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- OIDC state is consumed atomically; code is opaque and passed unchanged to token exchange.
			$state  = isset( $_POST['state'] ) && is_string( $_POST['state'] ) ? wp_unslash( $_POST['state'] ) : '';
			$code   = isset( $_POST['code'] ) && is_string( $_POST['code'] ) ? wp_unslash( $_POST['code'] ) : '';
			$issuer = isset( $_POST['iss'] ) && is_string( $_POST['iss'] ) ? wp_unslash( $_POST['iss'] ) : '';
			// phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$browser     = $this->browser();
			$transaction = preg_match( '/\A[a-f0-9]{64}\z/', $state ) && '' !== $browser ? $this->store->consume( $state, $browser ) : null;
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The OIDC state has already been consumed.
			if ( ! $transaction || isset( $_POST['error'] ) || '' === $code || strlen( $code ) > 2048 || LabProfile::ISSUER !== $issuer ) {
				throw new \RuntimeException( 'Invalid authorization response.' );
			}
			$identity = $this->provider->authenticate( $code, $transaction );
			$this->store->audit( 'authenticated', $correlation );
			$grant = $this->authorization->authorize( $identity, time() );
			if ( ! $grant || ! $this->sessions->issue( $grant ) ) {
				$this->store->audit( 'authorization_denied', $correlation );
				$this->deny();
			}
			$this->store->audit( 'authorization_granted', $correlation, $grant->user_id );
			wp_safe_redirect( admin_url( 'profile.php' ) );
			exit;
		} catch ( Throwable $exception ) {
			$this->store->audit( 'integration_failure', $correlation );
			$this->deny();
		}
	}

	/** Return to the local login page. */
	private function deny(): never {
		wp_safe_redirect( add_query_arg( 'corporate_sso_denied', '1', wp_login_url() ) );
		exit;
	}
}
