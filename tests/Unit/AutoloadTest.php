<?php
/**
 * Unit smoke test.
 *
 * @package CorporateSso
 */

namespace CorporateSso\Tests\Unit;

use CorporateSso\Tests\Fixtures\AutoloadProbe;
use PHPUnit\Framework\TestCase;

/**
 * Verifies the development autoloader without WordPress or network access.
 */
final class AutoloadTest extends TestCase {
	/**
	 * PSR-4 can resolve a fixture independently of WordPress.
	 */
	public function test_fixture_is_autoloaded(): void {
		self::assertTrue( class_exists( AutoloadProbe::class ) );
	}
}
