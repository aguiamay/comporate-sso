<?php
/**
 * Real local WordPress governance smoke tests.
 *
 * @package CorporateSso
 */

namespace CorporateSso\Tests\Integration;

use PHPUnit\Framework\TestCase;

/** Execute WordPress APIs in their own process using only synthetic accounts. */
final class LifecycleTest extends TestCase {
	/** Transaction consumption, durable policy, sessions and independent account isolation. */
	public function test_real_lifecycle(): void {
		$check  = <<<'PHP'
if (home_url() !== 'https://wp.ddev.site' || getenv('DDEV_PROJECT') !== 'wp') {
    WP_CLI::error('Wrong laboratory');
}
use CorporateSso\Application\LoginTransaction;
use CorporateSso\Application\Authorization;
use CorporateSso\Domain\Identity;
use CorporateSso\Infrastructure\LabProfile;
use CorporateSso\WordPress\LabStore;
use CorporateSso\WordPress\LabCommands;
use CorporateSso\WordPress\SessionGuard;
use CorporateSso\WordPress\HttpTransport;
$store = new LabStore($GLOBALS['wpdb']);
$commands = new LabCommands($store);
$guard = new SessionGuard($store);
$assert = static function ($condition, $label) { if (!$condition) { WP_CLI::error($label); } };
$transaction = LoginTransaction::create();
$store->store($transaction, 'test-browser');
$assert(null === $store->consume($transaction->state, 'other-browser'), 'Browser mismatch accepted');
$assert(null === $store->consume(str_repeat('a', 64), 'test-browser'), 'State mismatch accepted');
$assert($store->consume($transaction->state, 'test-browser')?->nonce === $transaction->nonce, 'Transaction not consumed');
$assert(null === $store->consume($transaction->state, 'test-browser'), 'Replay accepted');
$http = new HttpTransport();
$factory = new \Nyholm\Psr7\Factory\Psr17Factory();
$assert(200 === $http->sendRequest($factory->createRequest('GET', LabProfile::DISCOVERY))->getStatusCode(), 'Discovery failed');
$assert(200 === $http->sendRequest($factory->createRequest('GET', LabProfile::JWKS))->getStatusCode(), 'JWKS failed');
try { $http->sendRequest($factory->createRequest('GET', 'https://unexpected.invalid')); WP_CLI::error('Unapproved endpoint accepted'); } catch (\CorporateSso\Infrastructure\HttpFailure $e) {}
$subject = 'e75b7f7d-5708-48ca-9a25-1287b1c0a119';
$identity = new Identity(LabProfile::ISSUER, $subject);
$fixture = static function ($login) {
    $user = get_user_by('login', $login);
    if (!$user) {
        $id = wp_insert_user(['user_login' => $login, 'user_email' => $login . '@example.invalid', 'user_pass' => wp_generate_password(32), 'role' => 'subscriber']);
        if (is_wp_error($id)) { WP_CLI::error('Fixture creation failed'); }
        $user = get_user_by('id', $id);
    }
    return $user;
};
$user = $fixture('sso-lab-contract-managed');
$independent = $fixture('sso-lab-contract-independent');
if (!$store->for_user($user->ID)) { $commands->bind($user->ID, $subject); }
if ($store->for_user($user->ID)->blocked) { $commands->transition($user->ID, 'reactivate'); }
$commands->transition($user->ID, 'revoke');
$auth = new Authorization($store, LabProfile::SCOPE);
$assert(null === $auth->authorize($identity, time()), 'Revoked grant accepted');
$commands->transition($user->ID, 'grant');
$grant = $auth->authorize($identity, time());
$assert($grant && $grant->user_id === $user->ID, 'Grant not accepted');
$assert(null === $auth->authorize(new Identity(LabProfile::ISSUER, 'other-subject'), time()), 'Unknown identity accepted');
$assert(null === $auth->authorize(new Identity('https://other.invalid', $subject), time()), 'Other issuer accepted');
$assert(null === (new Authorization($store, 'other-scope'))->authorize($identity, time()), 'Other scope accepted');
$assert(null === $auth->authorize($identity, time()+901), 'Expired grant accepted');
$assert(is_wp_error(apply_filters('authenticate', $user, '', '')), 'Native managed login accepted');
$assert(!apply_filters('wp_is_application_passwords_available_for_user', true, $user), 'Application passwords allowed');
$assert($independent->ID === apply_filters('authenticate', $independent, '', '')->ID, 'Independent login affected');
$testPassword = wp_generate_password(32);
wp_set_password($testPassword, $independent->ID);
$assert(wp_authenticate($independent->user_login, $testPassword) instanceof WP_User, 'Native independent login failed');
wp_set_password($testPassword, $user->ID);
$assert(is_wp_error(wp_authenticate($user->user_login, $testPassword)), 'Native managed password accepted');
$manager = WP_Session_Tokens::get_instance($user->ID);
$tokens = [];
add_action('set_logged_in_cookie', static function ($cookie,$expire,$expiration,$userId,$scheme,$token) use (&$tokens) { $tokens[] = $token; }, 10, 6);
$assert($guard->issue($grant), 'Session issuance failed');
$assert($guard->issue($grant), 'Second session issuance failed');
$assert(2 === count($tokens), 'Expected two real session tokens');
$cookie = wp_generate_auth_cookie($user->ID, time()+600, 'logged_in', $tokens[0]);
$_COOKIE[LOGGED_IN_COOKIE] = $cookie;
$assert($user->ID === wp_validate_auth_cookie($cookie, 'logged_in'), 'WordPress auth cookie invalid');
$assert($user->ID === $guard->current_user($user->ID), 'Valid session rejected');
$otherManager = WP_Session_Tokens::get_instance($independent->ID);
$otherToken = $otherManager->create(time()+600);
$commands->transition($user->ID, 'block');
$assert(0 === $guard->current_user($user->ID), 'Old session authorized');
$assert(!$manager->verify($tokens[0]) && !$manager->verify($tokens[1]), 'Sessions not destroyed');
$assert(false === wp_validate_auth_cookie($cookie, 'logged_in'), 'WordPress cookie survived invalidation');
$assert($otherManager->verify($otherToken), 'Independent session destroyed');
// Simulate a stale session record surviving invalidation, including a reactivation.
$manager->update($tokens[0], ['expiration' => time()+600, 'corporate_sso_epoch' => $grant->epoch]);
$assert(0 === $guard->current_user($user->ID), 'Stale generation authorized');
$assert((bool)get_user_by('id',$user->ID), 'User removed');
try { $commands->transition($user->ID,'grant'); WP_CLI::error('Blocked identity granted'); } catch (\RuntimeException $e) {}
$commands->transition($user->ID, 'reactivate');
$assert(null !== $auth->authorize($identity, time()), 'Explicit reactivation failed');
$assert(0 === $guard->current_user($user->ID), 'Old session revived');
$commands->transition($user->ID, 'revoke');
$otherManager->destroy($otherToken);
WP_CLI::success('Local lifecycle verified');
PHP;
		$output = array();
		$status = 1;
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_exec -- Local CLI-only test with fixed command.
		exec( 'wp --path=/var/www/html eval ' . escapeshellarg( $check ) . ' 2>&1', $output, $status );
		self::assertSame( 0, $status, implode( "\n", $output ) );
		self::assertStringContainsString( 'Local lifecycle verified', implode( "\n", $output ) );
	}
}
