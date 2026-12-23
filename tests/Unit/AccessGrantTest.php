<?php
/**
 * Pure domain grant policy tests.
 *
 * @package CorporateSso
 */

namespace CorporateSso\Tests\Unit;

use CorporateSso\Domain\AccessGrant;
use PHPUnit\Framework\TestCase;

/** Domain tests without WordPress, database, or network. */
final class AccessGrantTest extends TestCase {
	/** Grant requires scope, validity, active status and absent block. */
	public function test_deny_by_default_and_block_precedence(): void {
		self::assertTrue( ( new AccessGrant( 1, 'a', true, false, 1, 100 ) )->allows( 'a', 99 ) );
		self::assertFalse( ( new AccessGrant( 1, 'a', true, false, 1, 100 ) )->allows( 'b', 99 ) );
		self::assertFalse( ( new AccessGrant( 1, 'a', true, false, 1, 100 ) )->allows( 'a', 100 ) );
		self::assertFalse( ( new AccessGrant( 1, 'a', false, false, 1, 100 ) )->allows( 'a', 99 ) );
		self::assertFalse( ( new AccessGrant( 1, 'a', true, true, 1, 100 ) )->allows( 'a', 99 ) );
	}
}
