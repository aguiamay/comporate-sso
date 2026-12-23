<?php
/**
 * Composition root for the explicitly local proof of concept.
 *
 * @package CorporateSso
 */

namespace CorporateSso\Bootstrap;

use CorporateSso\Application\Authorization;
use CorporateSso\Infrastructure\LabProfile;
use CorporateSso\Infrastructure\OidcClient;
use CorporateSso\WordPress\HttpTransport;
use CorporateSso\WordPress\LabCommands;
use CorporateSso\WordPress\LabStore;
use CorporateSso\WordPress\LoginController;
use CorporateSso\WordPress\SessionGuard;
use Throwable;
use wpdb;

/** Explicit wiring of the laboratory components. */
final class Plugin {
	/** Start only in the designated single-site DDEV project. */
	public static function boot(): void {
		if ( 'true' !== getenv( 'IS_DDEV_PROJECT' ) || 'wp' !== getenv( 'DDEV_PROJECT' ) || LabProfile::SITE !== home_url() || is_multisite() ) {
			return;
		}
		global $wpdb;
		if ( ! $wpdb instanceof wpdb ) {
			return;
		}
		$store = new LabStore( $wpdb );
		$guard = new SessionGuard( $store );
		$guard->register();
		$secret = getenv( 'CORPORATE_SSO_LAB_SECRET' );
		$path   = '/mnt/corporate-sso/lab/keycloak/.local/client-secret';
		if ( false === $secret && is_readable( $path ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents, WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContentsUnknown -- Local lab-only secret outside the document root.
			$secret = file_get_contents( $path );
		}
		$controller = new LoginController( new OidcClient( new HttpTransport(), trim( (string) $secret ) ), new Authorization( $store, LabProfile::SCOPE ), $store, $guard );
		$controller->register();
		if ( defined( 'WP_CLI' ) && WP_CLI && class_exists( 'WP_CLI' ) ) {
			self::register_cli( new LabCommands( $store ) );
		}
	}

	/**
	 * Register explicit administrative commands, available only through local shell.
	 *
	 * @param LabCommands $commands Commands.
	 */
	private static function register_cli( LabCommands $commands ): void {
		if ( ! class_exists( 'WP_CLI' ) ) {
			return;
		}
		\WP_CLI::add_command(
			'corporate-sso',
			static function ( array $args ) use ( $commands ): void {
				try {
					$action = $args[0] ?? '';
					if ( 'setup' === $action ) {
						$commands->setup();
					} elseif ( 'bind' === $action ) {
						$commands->bind( (int) ( $args[1] ?? 0 ), (string) ( $args[2] ?? '' ) );
					} elseif ( in_array( $action, array( 'grant', 'revoke', 'block', 'reactivate' ), true ) ) {
						$commands->transition( (int) ( $args[1] ?? 0 ), $action );
					} else {
						throw new \RuntimeException( 'Unknown operation.' );
					}
					\WP_CLI::success( 'Local operation completed.' );
				} catch ( Throwable $exception ) {
					\WP_CLI::error( 'Local operation failed.' );
				}
			},
			array( 'synopsis' => '<action> [<user_id>] [<subject>]' )
		);
	}
}
