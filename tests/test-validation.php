<?php
/**
 * Tests for the CF7 validation adapter.
 *
 * @package BusinessEmailFieldForCF7
 */

use BusinessEmailFieldForCF7\Domain_Rule_Resolver;
use BusinessEmailFieldForCF7\Validation;
use PHPUnit\Framework\TestCase;

/**
 * Validation sequence, final filter and action.
 */
class Test_Validation extends TestCase {

	/**
	 * Resets hooks, cached lists and the submission.
	 */
	protected function setUp(): void {
		befcf7_test_reset_hooks();
		Domain_Rule_Resolver::reset();

		WPCF7_Submission::$instance               = new WPCF7_Submission();
		WPCF7_Submission::$instance->contact_form = new WPCF7_ContactForm( 55 );
	}

	/**
	 * Validates one field through the adapter.
	 *
	 * @param mixed  $value Submitted value.
	 * @param string $type  Tag type.
	 * @param string $name  Field name.
	 * @return WPCF7_Validation
	 */
	private function run_validation( $value, $type = 'business_email*', $name = 'your-email' ) {
		WPCF7_Submission::$instance->posted_data[ $name ] = $value;

		return Validation::validate( new WPCF7_Validation(), new WPCF7_FormTag( $type, $name ) );
	}

	/**
	 * Returns the recorded action calls.
	 *
	 * @return array[]
	 */
	private function actions() {
		return befcf7_test_calls( 'befcf7_after_validate_business_email' );
	}

	/**
	 * Required empty field.
	 */
	public function test_required_empty_is_rejected() {
		$result = $this->run_validation( '' );

		$this->assertSame( array( 'your-email' => 'Please enter your business email address.' ), $result->invalid_fields );
		$this->assertSame( array( array( '', 'required', 55, 'your-email' ) ), $this->actions() );
		$this->assertSame( array( array( 'Please enter your business email address.', '', '', 55, 'your-email' ) ), befcf7_test_calls( 'befcf7_required_message' ) );
	}

	/**
	 * Optional empty field passes and fires no action.
	 */
	public function test_optional_empty_is_accepted_silently() {
		$result = $this->run_validation( '', 'business_email' );

		$this->assertTrue( $result->is_valid() );
		$this->assertSame( array(), $this->actions() );
		$this->assertSame( array(), befcf7_test_calls( 'befcf7_blocked_domains' ) );
	}

	/**
	 * Malformed values fail before domain rules and the final filter.
	 *
	 * @dataProvider invalid_values
	 *
	 * @param mixed $value Submitted value.
	 */
	public function test_invalid_values( $value ) {
		add_filter(
			'befcf7_validate_business_email',
			static function () {
				return true;
			}
		);

		$result = $this->run_validation( $value );

		$this->assertSame( array( 'your-email' => 'Please enter a valid email address.' ), $result->invalid_fields );
		$this->assertSame( array( array( '', 'invalid', 55, 'your-email' ) ), $this->actions() );
		$this->assertSame( array(), befcf7_test_calls( 'befcf7_blocked_domains' ) );
		$this->assertSame( array(), befcf7_test_calls( 'befcf7_validate_business_email' ) );
		$this->assertSame( '', befcf7_test_calls( 'befcf7_invalid_email_message' )[0][2] );
	}

	/**
	 * Invalid values.
	 *
	 * @return array[]
	 */
	public function invalid_values() {
		return array(
			'syntax'   => array( 'not-an-email' ),
			'array'    => array( array( 'a@acme.example' ) ),
			'too long' => array( str_repeat( 'a', 250 ) . '@acme.example' ),
			'unicode'  => array( 'jane@bücher.de' ),
		);
	}

	/**
	 * Blocked domain.
	 */
	public function test_blocked_domain_is_rejected() {
		$result = $this->run_validation( 'Jane@GMAIL.com' );

		$this->assertSame(
			array( 'your-email' => 'Please use your business email address. Personal email providers are not accepted.' ),
			$result->invalid_fields
		);
		$this->assertSame( array( array( 'gmail.com', 'blocked', 55, 'your-email' ) ), $this->actions() );
		$this->assertSame( array( 'Please use your business email address. Personal email providers are not accepted.', 'Jane@GMAIL.com', 'gmail.com', 55, 'your-email' ), befcf7_test_calls( 'befcf7_blocked_domain_message' )[0] );
	}

	/**
	 * Unlisted and allowed domains pass.
	 */
	public function test_unlisted_and_allowed_domains_pass() {
		$this->assertTrue( $this->run_validation( 'jane@acme.example' )->is_valid() );

		add_filter(
			'befcf7_allowed_domains',
			function ( $domains ) {
				$domains[] = 'gmail.com';
				return $domains;
			}
		);
		Domain_Rule_Resolver::reset();

		$this->assertTrue( $this->run_validation( 'jane@gmail.com' )->is_valid() );
		$this->assertSame( array( 'gmail.com', 'valid', 55, 'your-email' ), $this->actions()[1] );
	}

	/**
	 * The final filter receives context and can override domain policy both ways.
	 */
	public function test_final_filter_overrides_domain_policy() {
		add_filter(
			'befcf7_validate_business_email',
			static function () {
				return true;
			}
		);
		$this->assertTrue( $this->run_validation( 'jane@gmail.com' )->is_valid() );
		$this->assertSame( array( false, 'jane@gmail.com', 'gmail.com', 55, 'your-email' ), befcf7_test_calls( 'befcf7_validate_business_email' )[0] );

		befcf7_test_reset_hooks();
		add_filter(
			'befcf7_validate_business_email',
			function () {
				return 0;
			}
		);

		$result = $this->run_validation( 'jane@acme.example' );
		$this->assertSame( array( 'your-email' => 'Please enter an accepted business email address.' ), $result->invalid_fields );
		$this->assertSame( array( array( 'acme.example', 'rejected', 55, 'your-email' ) ), $this->actions() );
		$this->assertSame( array(), befcf7_test_calls( 'befcf7_blocked_domain_message' ) );
	}

	/**
	 * Rejecting a blocked domain keeps the blocked message.
	 */
	public function test_final_filter_rejecting_blocked_domain_uses_blocked_message() {
		add_filter(
			'befcf7_validate_business_email',
			static function () {
				return false;
			}
		);

		$this->run_validation( 'jane@gmail.com' );
		$this->assertSame( 'blocked', $this->actions()[0][1] );
		$this->assertSame( array(), befcf7_test_calls( 'befcf7_validation_message' ) );
	}

	/**
	 * The final filter cannot rescue a required empty field.
	 */
	public function test_final_filter_cannot_override_required() {
		add_filter(
			'befcf7_validate_business_email',
			static function () {
				return true;
			}
		);

		$this->assertFalse( $this->run_validation( '' )->is_valid() );
		$this->assertSame( array(), befcf7_test_calls( 'befcf7_validate_business_email' ) );
	}

	/**
	 * The action never receives the email address.
	 */
	public function test_action_never_receives_email() {
		foreach ( array( 'jane@gmail.com', 'jane@acme.example', 'bad', '' ) as $value ) {
			$this->run_validation( $value );
		}

		foreach ( $this->actions() as $args ) {
			$this->assertCount( 4, $args );
			$this->assertStringNotContainsString( '@', implode( ' ', $args ) );
		}
	}

	/**
	 * Errors land on the right field when a form has several.
	 */
	public function test_multiple_fields_validate_independently() {
		WPCF7_Submission::$instance->posted_data = array(
			'work'     => 'jane@acme.example',
			'personal' => 'jane@gmail.com',
			'optional' => '',
		);

		$result = new WPCF7_Validation();
		$result = Validation::validate( $result, new WPCF7_FormTag( 'business_email*', 'work' ) );
		$result = Validation::validate( $result, new WPCF7_FormTag( 'business_email*', 'personal' ) );
		$result = Validation::validate( $result, new WPCF7_FormTag( 'business_email', 'optional' ) );

		$this->assertSame( array( 'personal' ), array_keys( $result->invalid_fields ) );
		$this->assertCount( 2, $this->actions() );
	}

	/**
	 * No submission means nothing to validate.
	 */
	public function test_without_submission_result_is_unchanged() {
		WPCF7_Submission::$instance = null;

		$result = Validation::validate( new WPCF7_Validation(), new WPCF7_FormTag( 'business_email*', 'x' ) );
		$this->assertTrue( $result->is_valid() );
	}
}
