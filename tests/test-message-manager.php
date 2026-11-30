<?php
/**
 * Tests for Message_Manager.
 *
 * @package BusinessEmailFieldForCF7
 */

use BusinessEmailFieldForCF7\Message_Manager;
use PHPUnit\Framework\TestCase;

/**
 * Default messages and message filters.
 */
class Test_Message_Manager extends TestCase {

	/**
	 * Resets hooks and the form's Messages tab values.
	 */
	protected function setUp(): void {
		befcf7_test_reset_hooks();
		$GLOBALS['befcf7_test_form_messages'] = array();
	}

	/**
	 * The four messages are added to the CF7 Messages tab with their defaults.
	 */
	public function test_registers_cf7_messages() {
		$messages = Message_Manager::register_cf7_messages(
			array(
				'mail_sent_ok' => array(
					'description' => 'Sent',
					'default'     => 'Thanks',
				),
			)
		);

		$this->assertArrayHasKey( 'mail_sent_ok', $messages );

		$expected = array(
			'befcf7_required'       => 'required',
			'befcf7_invalid_email'  => 'invalid',
			'befcf7_blocked_domain' => 'blocked',
			'befcf7_validation'     => 'validation',
		);

		foreach ( $expected as $key => $type ) {
			$this->assertSame( Message_Manager::get_default( $type ), $messages[ $key ]['default'], $key );
			$this->assertNotEmpty( $messages[ $key ]['description'], $key );
		}

		$this->assertSame( 'not an array', Message_Manager::register_cf7_messages( 'not an array' ) );
	}

	/**
	 * The form's Messages tab value is used and passed to the filter.
	 */
	public function test_uses_form_message_from_messages_tab() {
		$GLOBALS['befcf7_test_form_messages']['befcf7_blocked_domain'] = '  Use your work email, please.  ';

		$this->assertSame( 'Use your work email, please.', Message_Manager::get( 'blocked', 'a@gmail.com', 'gmail.com', 1, 'f' ) );
		$this->assertSame( 'Use your work email, please.', befcf7_test_calls( 'befcf7_blocked_domain_message' )[0][0] );

		// Other types are unaffected.
		$this->assertSame( Message_Manager::get_default( 'invalid' ), Message_Manager::get( 'invalid', 'x', '', 1, 'f' ) );
	}

	/**
	 * Forms without a value (saved before activation) or with an empty field
	 * fall back to the built-in default.
	 */
	public function test_empty_form_message_falls_back_to_default() {
		$GLOBALS['befcf7_test_form_messages']['befcf7_required'] = '   ';

		$this->assertSame( Message_Manager::get_default( 'required' ), Message_Manager::get( 'required', '', '', 1, 'f' ) );
		$this->assertSame( Message_Manager::get_default( 'blocked' ), Message_Manager::get( 'blocked', 'a@gmail.com', 'gmail.com', 1, 'f' ) );
	}

	/**
	 * A developer filter still overrides the Messages tab, and a bad filter
	 * value falls back to the Messages tab value.
	 */
	public function test_filter_overrides_form_message() {
		$GLOBALS['befcf7_test_form_messages']['befcf7_validation'] = 'Form says no.';

		add_filter(
			'befcf7_validation_message',
			function () {
				return 'Code says no.';
			}
		);
		$this->assertSame( 'Code says no.', Message_Manager::get( 'validation', 'a@b.com', 'b.com', 1, 'f' ) );

		befcf7_test_reset_hooks();
		add_filter(
			'befcf7_validation_message',
			function () {
				return array();
			}
		);
		$this->assertSame( 'Form says no.', Message_Manager::get( 'validation', 'a@b.com', 'b.com', 1, 'f' ) );
	}

	/**
	 * Each type uses its own default and filter, once.
	 *
	 * @dataProvider types
	 *
	 * @param string $type    Message type.
	 * @param string $hook    Filter name.
	 * @param string $expected Default message.
	 */
	public function test_defaults_and_filters( $type, $hook, $expected ) {
		$this->assertSame( $expected, Message_Manager::get( $type, 'a@b.com', 'b.com', 3, 'f' ) );
		$this->assertSame( array( array( $expected, 'a@b.com', 'b.com', 3, 'f' ) ), befcf7_test_calls( $hook ) );

		foreach ( array( 'befcf7_required_message', 'befcf7_invalid_email_message', 'befcf7_blocked_domain_message', 'befcf7_validation_message' ) as $other ) {
			if ( $other !== $hook ) {
				$this->assertSame( array(), befcf7_test_calls( $other ), $other );
			}
		}
	}

	/**
	 * Message types.
	 *
	 * @return array[]
	 */
	public function types() {
		return array(
			array( 'required', 'befcf7_required_message', 'Please enter your business email address.' ),
			array( 'invalid', 'befcf7_invalid_email_message', 'Please enter a valid email address.' ),
			array( 'blocked', 'befcf7_blocked_domain_message', 'Please use your business email address. Personal email providers are not accepted.' ),
			array( 'validation', 'befcf7_validation_message', 'Please enter an accepted business email address.' ),
		);
	}

	/**
	 * A filter can target one form and field.
	 */
	public function test_filter_can_target_form_and_field() {
		add_filter(
			'befcf7_blocked_domain_message',
			function ( $message, $email, $domain, $form_id, $field_name ) {
				return ( 123 === $form_id && 'your-email' === $field_name ) ? 'Use your company email.' : $message;
			},
			10,
			5
		);

		$this->assertSame( 'Use your company email.', Message_Manager::get( 'blocked', 'a@gmail.com', 'gmail.com', 123, 'your-email' ) );
		$this->assertSame( Message_Manager::get_default( 'blocked' ), Message_Manager::get( 'blocked', 'a@gmail.com', 'gmail.com', 124, 'your-email' ) );
	}

	/**
	 * HTML is stripped and bad values fall back to the default.
	 */
	public function test_filtered_messages_are_sanitized() {
		$returns = array( '<b>Bold</b> <script>alert(1)</script>text', '', '   ', array( 'x' ), null, 5 );
		$expect  = array( 'Bold text', null, null, null, null, null );

		foreach ( $returns as $i => $return ) {
			befcf7_test_reset_hooks();
			add_filter(
				'befcf7_invalid_email_message',
				function () use ( $return ) {
					return $return;
				}
			);

			$this->assertSame(
				$expect[ $i ] ?? Message_Manager::get_default( 'invalid' ),
				Message_Manager::get( 'invalid', 'x', '', 1, 'f' ),
				"Case $i"
			);
		}
	}
}
