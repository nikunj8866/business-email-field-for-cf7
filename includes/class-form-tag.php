<?php
/**
 * Business email form-tag.
 *
 * @package BusinessEmailFieldForCF7
 */

namespace BusinessEmailFieldForCF7;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the `business_email` form-tag, renders it and adds it to the
 * CF7 form-tag generator.
 */
final class Form_Tag {

	/**
	 * Form-tag base type.
	 */
	const TYPE = 'business_email';

	/**
	 * Maximum length of an email address.
	 */
	const MAX_LENGTH = 254;

	/**
	 * Registers the optional and required form-tag types.
	 *
	 * Runs on `wpcf7_init`.
	 *
	 * @return void
	 */
	public static function register() {
		wpcf7_add_form_tag(
			array( self::TYPE, self::TYPE . '*' ),
			array( __CLASS__, 'render' ),
			array(
				'name-attr' => true,
			)
		);
	}

	/**
	 * Renders the form-tag as an email input.
	 *
	 * @param \WPCF7_FormTag $tag The form-tag.
	 * @return string HTML.
	 */
	public static function render( $tag ) {
		if ( empty( $tag->name ) ) {
			return '';
		}

		$validation_error = wpcf7_get_validation_error( $tag->name );

		$class = wpcf7_form_controls_class( $tag->type, 'wpcf7-text wpcf7-validates-as-email' );

		if ( $validation_error ) {
			$class .= ' wpcf7-not-valid';
		}

		$atts = array(
			'size'         => $tag->get_size_option( '40' ),
			'maxlength'    => self::MAX_LENGTH,
			'class'        => $tag->get_class_option( $class ),
			'id'           => $tag->get_id_option(),
			'tabindex'     => $tag->get_option( 'tabindex', 'signed_int', true ),
			'readonly'     => $tag->has_option( 'readonly' ),
			'autocomplete' => self::get_autocomplete( $tag ),
		);

		if ( $tag->is_required() ) {
			$atts['aria-required'] = 'true';
		}

		if ( $validation_error ) {
			$atts['aria-invalid']     = 'true';
			$atts['aria-describedby'] = wpcf7_get_validation_error_reference( $tag->name );
		} else {
			$atts['aria-invalid'] = 'false';
		}

		$value = (string) reset( $tag->values );

		if ( $tag->has_option( 'placeholder' ) ) {
			$atts['placeholder'] = $value;
			$value               = '';
		}

		$value = $tag->get_default_option( $value );
		$value = wpcf7_get_hangover( $tag->name, $value );

		$atts['value'] = is_string( $value ) ? $value : '';
		$atts['type']  = 'email';
		$atts['name']  = $tag->name;

		return sprintf(
			'<span class="wpcf7-form-control-wrap" data-name="%1$s"><input %2$s />%3$s</span>',
			esc_attr( $tag->name ),
			wpcf7_format_atts( $atts ),
			$validation_error
		);
	}

	/**
	 * Returns the autocomplete attribute value.
	 *
	 * `WPCF7_FormTag::get_autocomplete_option()` is not available in every
	 * supported CF7 version, so fall back to reading the option directly.
	 *
	 * @param \WPCF7_FormTag $tag The form-tag.
	 * @return string|false
	 */
	private static function get_autocomplete( $tag ) {
		if ( method_exists( $tag, 'get_autocomplete_option' ) ) {
			return $tag->get_autocomplete_option();
		}

		return $tag->get_option( 'autocomplete', '[-0-9a-zA-Z]+', true );
	}

	/**
	 * Adds the Business Email panel to the CF7 form-tag generator.
	 *
	 * Runs on `wpcf7_admin_init`.
	 *
	 * @return void
	 */
	public static function register_tag_generator() {
		\WPCF7_TagGenerator::get_instance()->add(
			self::TYPE,
			__( 'business email', 'business-email-field-for-contact-form-7' ),
			array( __CLASS__, 'render_tag_generator' ),
			array( 'version' => '2' )
		);
	}

	/**
	 * Renders the form-tag generator panel.
	 *
	 * @param \WPCF7_ContactForm   $contact_form The contact form being edited.
	 * @param array<string, mixed> $options      Panel options from CF7.
	 * @return void
	 */
	public static function render_tag_generator( $contact_form, $options ) {
		$tgg = new \WPCF7_TagGeneratorGenerator( $options['content'] );

		?>
		<header class="description-box">
			<h3><?php esc_html_e( 'Business email field form-tag generator', 'business-email-field-for-contact-form-7' ); ?></h3>
			<p><?php esc_html_e( 'Generates a form-tag for an email field that rejects personal and temporary email domains.', 'business-email-field-for-contact-form-7' ); ?></p>
		</header>

		<div class="control-box">
			<?php
			$tgg->print(
				'field_type',
				array(
					'with_required'  => true,
					'select_options' => array(
						self::TYPE => __( 'Business email field', 'business-email-field-for-contact-form-7' ),
					),
				)
			);

			$tgg->print( 'field_name', array( 'ask_if' => 'author_email' ) );
			$tgg->print( 'id_attr' );
			$tgg->print( 'class_attr' );
			$tgg->print( 'default_value', array( 'with_placeholder' => true ) );
			?>
		</div>

		<footer class="insert-box">
			<?php
			$tgg->print( 'insert_box_content' );
			$tgg->print( 'mail_tag_tip' );
			?>
		</footer>
		<?php
	}
}
