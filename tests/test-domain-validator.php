<?php
/**
 * Tests for Domain_Validator.
 *
 * @package BusinessEmailFieldForCF7
 */

use BusinessEmailFieldForCF7\Domain_Validator;
use PHPUnit\Framework\TestCase;

/**
 * Domain normalization and email syntax tests.
 */
class Test_Domain_Validator extends TestCase {

	/**
	 * Valid emails return their normalized domain.
	 */
	public function test_returns_lowercase_domain() {
		$this->assertSame( 'example.com', Domain_Validator::get_email_domain( 'Jane@Example.COM' ) );
		$this->assertSame( 'example.com', Domain_Validator::get_email_domain( '  jane@example.com  ' ) );
	}

	/**
	 * Malformed and non-string values are invalid.
	 *
	 * @dataProvider invalid_values
	 *
	 * @param mixed $value Value.
	 */
	public function test_invalid_values_return_empty_string( $value ) {
		$this->assertSame( '', Domain_Validator::get_email_domain( $value ) );
	}

	/**
	 * Invalid values.
	 *
	 * @return array[]
	 */
	public function invalid_values() {
		return array(
			'array'          => array( array( 'jane@example.com' ) ),
			'int'            => array( 42 ),
			'null'           => array( null ),
			'no at'          => array( 'jane.example.com' ),
			'no tld'         => array( 'jane@localhost' ),
			'double dot'     => array( 'jane@example..com' ),
			'leading hyphen' => array( 'jane@-example.com' ),
			'numeric tld'    => array( 'jane@example.123' ),
			'unicode domain' => array( 'jane@bücher.de' ),
			'unicode tld'    => array( 'jane@example.рф' ),
			'too long'       => array( str_repeat( 'a', 64 ) . '@' . str_repeat( 'b', 186 ) . '.com' ),
			'underscore'     => array( 'jane@exa_mple.com' ),
			'label too long' => array( 'jane@' . str_repeat( 'a', 64 ) . '.com' ),
			'html'           => array( '<b>@example.com' ),
		);
	}

	/**
	 * Punycode domains are accepted as ASCII.
	 */
	public function test_punycode_is_accepted() {
		$this->assertSame( 'xn--bcher-kva.de', Domain_Validator::get_email_domain( 'jane@xn--bcher-kva.de' ) );
	}

	/**
	 * A 254-character address is accepted; 255 is not.
	 */
	public function test_length_limit() {
		$domain = str_repeat( 'a', 60 ) . '.' . str_repeat( 'b', 60 ) . '.' . str_repeat( 'c', 60 ) . '.com';
		$local  = str_repeat( 'x', 254 - strlen( $domain ) - 1 );

		$this->assertSame( 254, strlen( $local . '@' . $domain ) );
		$this->assertSame( $domain, Domain_Validator::get_email_domain( $local . '@' . $domain ) );
		$this->assertSame( '', Domain_Validator::get_email_domain( 'x' . $local . '@' . $domain ) );
	}

	/**
	 * Lookup tables drop invalid entries and normalize case.
	 */
	public function test_to_lookup_normalizes_and_ignores_invalid_entries() {
		$lookup = Domain_Validator::to_lookup(
			array( 'Gmail.COM', ' yahoo.com ', '', 'not a domain', null, array( 'x.com' ), 5, 'localhost', 'gmail.com' )
		);

		$this->assertSame(
			array(
				'gmail.com' => true,
				'yahoo.com' => true,
			),
			$lookup
		);
	}
}
