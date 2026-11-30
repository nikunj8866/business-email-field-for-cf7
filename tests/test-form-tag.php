<?php
/**
 * Tests for Form_Tag.
 *
 * @package BusinessEmailFieldForCF7
 */

use BusinessEmailFieldForCF7\Form_Tag;
use PHPUnit\Framework\TestCase;

/**
 * Form-tag registration and rendering.
 */
class Test_Form_Tag extends TestCase {

	/**
	 * Clears validation errors.
	 */
	protected function setUp(): void {
		$GLOBALS['befcf7_test_validation_errors'] = array();
	}

	/**
	 * Both tag types are registered with a name attribute.
	 */
	public function test_registers_tag_types() {
		Form_Tag::register();

		list( $types, $callback, $features ) = $GLOBALS['befcf7_test_form_tags'];

		$this->assertSame( array( 'business_email', 'business_email*' ), $types );
		$this->assertTrue( is_callable( $callback ) );
		$this->assertSame( array( 'name-attr' => true ), $features );
	}

	/**
	 * Renders an email input with supported attributes.
	 */
	public function test_renders_supported_attributes() {
		$html = Form_Tag::render(
			new WPCF7_FormTag(
				'business_email*',
				'your-email',
				array( 'id:work', 'class:form-control', 'autocomplete:email', 'size:30', 'readonly', 'tabindex:2', 'placeholder' ),
				array( 'Work email' )
			)
		);

		$this->assertStringContainsString( 'data-name="your-email"', $html );
		$this->assertStringContainsString( 'type="email"', $html );
		$this->assertStringContainsString( 'name="your-email"', $html );
		$this->assertStringContainsString( 'id="work"', $html );
		$this->assertStringContainsString( 'form-control', $html );
		$this->assertStringContainsString( 'wpcf7-validates-as-required', $html );
		$this->assertStringContainsString( 'autocomplete="email"', $html );
		$this->assertStringContainsString( 'size="30"', $html );
		$this->assertStringContainsString( 'readonly="readonly"', $html );
		$this->assertStringContainsString( 'tabindex="2"', $html );
		$this->assertStringContainsString( 'placeholder="Work email"', $html );
		$this->assertStringContainsString( 'maxlength="254"', $html );
		$this->assertStringContainsString( 'aria-required="true"', $html );
		$this->assertStringContainsString( 'aria-invalid="false"', $html );
		$this->assertStringContainsString( 'value=""', $html );
	}

	/**
	 * Optional fields are not marked required and get the default size.
	 */
	public function test_optional_field() {
		$html = Form_Tag::render( new WPCF7_FormTag( 'business_email', 'your-email' ) );

		$this->assertStringNotContainsString( 'aria-required', $html );
		$this->assertStringContainsString( 'size="40"', $html );
		$this->assertStringContainsString( 'wpcf7-business_email', $html );
	}

	/**
	 * Unsupported options are ignored.
	 */
	public function test_unsupported_options_are_not_rendered() {
		$html = Form_Tag::render(
			new WPCF7_FormTag( 'business_email', 'e', array( 'disabled', 'minlength:5', 'maxlength:10', 'aria-label:x' ) )
		);

		$this->assertStringNotContainsString( 'disabled', $html );
		$this->assertStringNotContainsString( 'minlength', $html );
		$this->assertStringNotContainsString( 'maxlength="10"', $html );
		$this->assertStringNotContainsString( 'aria-label', $html );
	}

	/**
	 * Attribute values are escaped.
	 */
	public function test_placeholder_is_escaped() {
		$html = Form_Tag::render(
			new WPCF7_FormTag( 'business_email', 'e', array( 'placeholder' ), array( '"><script>alert(1)</script>' ) )
		);

		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertStringContainsString( '&quot;&gt;&lt;script&gt;', $html );
	}

	/**
	 * Validation errors set aria attributes and the error class.
	 */
	public function test_validation_error_markup() {
		$GLOBALS['befcf7_test_validation_errors'] = array( 'e' => 'Bad' );

		$html = Form_Tag::render( new WPCF7_FormTag( 'business_email*', 'e' ) );

		$this->assertStringContainsString( 'aria-invalid="true"', $html );
		$this->assertStringContainsString( 'aria-describedby="err-e"', $html );
		$this->assertStringContainsString( 'wpcf7-not-valid', $html );
		$this->assertStringContainsString( 'wpcf7-not-valid-tip', $html );
	}

	/**
	 * A tag without a name renders nothing.
	 */
	public function test_nameless_tag_renders_nothing() {
		$this->assertSame( '', Form_Tag::render( new WPCF7_FormTag( 'business_email', '' ) ) );
	}

	/**
	 * Rendering does not load the blocked-domain list.
	 */
	public function test_render_does_not_load_domain_list() {
		Form_Tag::render( new WPCF7_FormTag( 'business_email', 'e' ) );

		$included = array_map( 'realpath', get_included_files() );
		$data     = realpath( dirname( __DIR__ ) . '/includes/data/blocked-domains.php' );

		// Other test classes may already have loaded the list in this process.
		if ( in_array( $data, $included, true ) ) {
			$this->markTestSkipped( 'Run alone to check: vendor/bin/phpunit --filter test_render_does_not_load_domain_list' );
		}

		$this->assertNotContains( $data, $included );
	}
}
