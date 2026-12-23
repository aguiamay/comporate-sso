<?php
/**
 * Local WordPress smoke test.
 *
 * @package CorporateSso
 */

namespace CorporateSso\Tests\Integration;

use PHPUnit\Framework\TestCase;

/**
 * Verifies the real WordPress installation through WP-CLI in a separate process.
 */
final class WordPressPluginTest extends TestCase {
	/**
	 * WordPress recognizes and loads the active minimal plugin and runtime dependencies.
	 */
	public function test_wordpress_loads_plugin(): void {
		$check  = <<<'PHP'
require_once ABSPATH . 'wp-admin/includes/plugin.php';
$plugin = 'corporate-sso/corporate-sso.php';
$plugins = get_plugins();
if ( home_url() !== 'https://wp.ddev.site' || ! isset( $plugins[ $plugin ] ) || ! is_plugin_active( $plugin ) ) {
    WP_CLI::error( 'Expected local active plugin was not found.' );
}
if ( ! in_array( realpath( WP_PLUGIN_DIR . '/' . $plugin ), array_map( 'realpath', get_included_files() ), true ) ) {
    WP_CLI::error( 'WordPress did not load the plugin.' );
}
if ( ! class_exists( \Facile\OpenIDClient\Service\AuthorizationService::class ) || class_exists( \PHPUnit\Framework\TestCase::class ) ) {
    WP_CLI::error( 'Unexpected runtime dependency set.' );
}
if ( ! str_starts_with( (new ReflectionClass( \Facile\OpenIDClient\Service\AuthorizationService::class ))->getFileName(), realpath( WP_PLUGIN_DIR . '/corporate-sso/vendor' ) . '/' ) ) {
    WP_CLI::error( 'OIDC class was not loaded from the plugin runtime.' );
}
WP_CLI::success( 'Local plugin and runtime loaded.' );
PHP;
		$output = array();
		$status = 1;
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_exec -- Local CLI-only test with fixed command.
		exec( 'wp --path=/var/www/html eval ' . escapeshellarg( $check ) . ' 2>&1', $output, $status );
		self::assertSame( 0, $status, implode( "\n", $output ) );
		self::assertStringContainsString( 'Local plugin and runtime loaded.', implode( "\n", $output ) );
	}
}
