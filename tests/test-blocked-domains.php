<?php
/**
 * Tests for the predefined blocked-domain list.
 *
 * @package BusinessEmailFieldForCF7
 */

use BusinessEmailFieldForCF7\Domain_Validator;
use PHPUnit\Framework\TestCase;

/**
 * Data file contents.
 */
class Test_Blocked_Domains extends TestCase {

	/**
	 * Loaded list.
	 *
	 * @var string[]
	 */
	private static $domains;

	/**
	 * Loads the list once.
	 */
	public static function setUpBeforeClass(): void {
		self::$domains = require dirname( __DIR__ ) . '/includes/data/blocked-domains.php';
	}

	/**
	 * Common providers stay in the list after each refresh.
	 */
	public function test_contains_common_providers() {
		$lookup = array_flip( self::$domains );

		foreach ( array( 'gmail.com', 'yahoo.co.in', 'mailinator.com', 'outlook.com', 'hotmail.com', 'icloud.com', 'privaterelay.appleid.com' ) as $domain ) {
			$this->assertArrayHasKey( $domain, $lookup, $domain );
		}
	}

	/**
	 * Known business domains are not blocked.
	 */
	public function test_excludes_business_domains() {
		$lookup = array_flip( self::$domains );

		foreach ( array( 'google.com', 'microsoft.com', 'apple.com', 'amazon.com', 'salesforce.com', 'wordpress.org', 'automattic.com' ) as $domain ) {
			$this->assertArrayNotHasKey( $domain, $lookup, $domain );
		}
	}

	/**
	 * Every entry is already normalized, unique and sorted, so the resolver can
	 * use the list without normalizing it.
	 */
	public function test_entries_are_normalized_unique_and_sorted() {
		$this->assertGreaterThan( 30000, count( self::$domains ) );
		$this->assertSame( self::$domains, array_values( array_unique( self::$domains ) ) );

		$sorted = self::$domains;
		sort( $sorted, SORT_STRING );
		$this->assertSame( $sorted, self::$domains );

		$this->assertSame( count( self::$domains ), count( Domain_Validator::to_lookup( self::$domains ) ) );
	}
}
