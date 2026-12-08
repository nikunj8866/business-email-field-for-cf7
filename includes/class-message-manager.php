<?php
/**
 * Validation error messages.
 *
 * @package BusinessEmailFieldForCF7
 */

namespace BusinessEmailFieldForCF7;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides error messages, adds them to the CF7 Messages tab and applies the
 * matching message filter.
 *
 * Message order: the form's Messages tab value, then the built-in default if
 * that is empty, then the developer message filter.
 */
final class Message_Manager {

	const REQUIRED   = 'required';
	const INVALID    = 'invalid';
	const BLOCKED    = 'blocked';
	const VALIDATION = 'validation';

	/**
	 * CF7 message keys (Messages tab) for each message type.
	 *
	 * @var array<string, string>
	 */
	const CF7_KEYS = array(
		self::REQUIRED   => 'befcf7_required',
		self::INVALID    => 'befcf7_invalid_email',
		self::BLOCKED    => 'befcf7_blocked_domain',
		self::VALIDATION => 'befcf7_validation',
	);

	/**
	 * Adds the business email messages to the CF7 Messages tab.
	 *
	 * Runs on the `wpcf7_messages` filter.
	 *
	 * @param array<string, array{description: string, default: string}> $messages CF7 messages.
	 * @return array<string, array{description: string, default: string}>
	 */
	public static function register_cf7_messages( $messages ) {
		if ( ! is_array( $messages ) ) {
			return $messages;
		}

		$descriptions = array(
			self::REQUIRED   => __( 'Business email field is required but empty', 'business-email-field-for-contact-form-7' ),
			self::INVALID    => __( 'Business email address is not a valid email address', 'business-email-field-for-contact-form-7' ),
			self::BLOCKED    => __( 'Business email address uses a blocked (personal or temporary) domain', 'business-email-field-for-contact-form-7' ),
			self::VALIDATION => __( 'Business email address was rejected by custom validation code', 'business-email-field-for-contact-form-7' ),
		);

		foreach ( self::CF7_KEYS as $type => $key ) {
			$messages[ $key ] = array(
				'description' => $descriptions[ $type ],
				'default'     => self::get_default( $type ),
			);
		}

		return $messages;
	}

	/**
	 * Returns the current form's Messages tab value for a type, or the
	 * built-in default when the form has none.
	 *
	 * Forms saved before this plugin was active have no value until they are
	 * saved again, and a field left empty in the Messages tab also falls back.
	 *
	 * @param string $type One of the class constants.
	 * @return string
	 */
	public static function get_form_message( $type ) {
		$default = self::get_default( $type );

		if ( ! isset( self::CF7_KEYS[ $type ] ) || ! function_exists( 'wpcf7_get_message' ) ) {
			return $default;
		}

		$message = wpcf7_get_message( self::CF7_KEYS[ $type ] );

		if ( ! is_string( $message ) || '' === trim( $message ) ) {
			return $default;
		}

		return trim( $message );
	}

	/**
	 * Returns the error message for a failed validation.
	 *
	 * Call this only when an error is reported. It applies one filter, once.
	 * The filter receives the form's Messages tab value (or the default).
	 *
	 * @param string $type       One of the class constants.
	 * @param string $email      Submitted email, or empty string for required errors.
	 * @param string $domain     Normalized domain, or empty string for required and invalid errors.
	 * @param int    $form_id    CF7 form ID.
	 * @param string $field_name CF7 field name.
	 * @return string Plain-text message.
	 */
	public static function get( $type, $email, $domain, $form_id, $field_name ) {
		$default = self::get_form_message( $type );

		switch ( $type ) {
			case self::REQUIRED:
				/**
				 * Filters the message shown when a required business email field is empty.
				 *
				 * @since 1.0.0
				 *
				 * @param string $message    Message.
				 * @param string $email      Always an empty string.
				 * @param string $domain     Always an empty string.
				 * @param int    $form_id    CF7 form ID.
				 * @param string $field_name CF7 field name.
				 */
				$message = apply_filters( 'befcf7_required_message', $default, $email, $domain, $form_id, $field_name );
				break;

			case self::INVALID:
				/**
				 * Filters the message shown when the value is not a valid email address.
				 *
				 * @since 1.0.0
				 *
				 * @param string $message    Message.
				 * @param string $email      Submitted value, or an empty string if it was not a string.
				 * @param string $domain     Always an empty string.
				 * @param int    $form_id    CF7 form ID.
				 * @param string $field_name CF7 field name.
				 */
				$message = apply_filters( 'befcf7_invalid_email_message', $default, $email, $domain, $form_id, $field_name );
				break;

			case self::BLOCKED:
				/**
				 * Filters the message shown when a domain rule blocks the domain.
				 *
				 * @since 1.0.0
				 *
				 * @param string $message    Message.
				 * @param string $email      Submitted email address.
				 * @param string $domain     Normalized domain.
				 * @param int    $form_id    CF7 form ID.
				 * @param string $field_name CF7 field name.
				 */
				$message = apply_filters( 'befcf7_blocked_domain_message', $default, $email, $domain, $form_id, $field_name );
				break;

			default:
				/**
				 * Filters the message shown when `befcf7_validate_business_email`
				 * rejects a domain that no rule blocked.
				 *
				 * @since 1.0.0
				 *
				 * @param string $message    Message.
				 * @param string $email      Submitted email address.
				 * @param string $domain     Normalized domain.
				 * @param int    $form_id    CF7 form ID.
				 * @param string $field_name CF7 field name.
				 */
				$message = apply_filters( 'befcf7_validation_message', $default, $email, $domain, $form_id, $field_name );
		}

		if ( ! is_string( $message ) ) {
			return $default;
		}

		$message = trim( wp_strip_all_tags( $message ) );

		return '' === $message ? $default : $message;
	}

	/**
	 * Returns the default message for an error type.
	 *
	 * @param string $type One of the class constants.
	 * @return string
	 */
	public static function get_default( $type ) {
		switch ( $type ) {
			case self::REQUIRED:
				return __( 'Please enter your business email address.', 'business-email-field-for-contact-form-7' );

			case self::INVALID:
				return __( 'Please enter a valid email address.', 'business-email-field-for-contact-form-7' );

			case self::BLOCKED:
				return __( 'Please use your business email address. Personal email providers are not accepted.', 'business-email-field-for-contact-form-7' );

			default:
				return __( 'Please enter an accepted business email address.', 'business-email-field-for-contact-form-7' );
		}
	}
}
