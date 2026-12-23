<?php
/**
 * Dependency loading smoke test.
 *
 * @package CorporateSso
 */

namespace CorporateSso\Tests\Contract;

use Composer\InstalledVersions;
use Facile\OpenIDClient\Service\AuthorizationService;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Psr18Client;

/**
 * Verifies that the locked OIDC client and PSR HTTP implementations load.
 */
final class DependencyTest extends TestCase {
	/**
	 * The selected version and its HTTP entry points are available.
	 */
	public function test_oidc_dependencies_load(): void {
		self::assertSame( '1.2.0', InstalledVersions::getPrettyVersion( 'facile-it/php-openid-client' ) );
		self::assertTrue( class_exists( AuthorizationService::class ) );
		self::assertTrue( class_exists( Psr17Factory::class ) );
		self::assertTrue( class_exists( Psr18Client::class ) );
	}
}
