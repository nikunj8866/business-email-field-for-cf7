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
 * Provides default error messages and applies the matching message filter.
 */
final class Message_Manager {

	const REQUIRED   = 'required';
	const INVALID    = 'invalid';
	const BLOCKED    = 'blocked';
	const VALIDATION = 'validation';

	/**
	 * Returns the error message for a failed validation.
	 *
	 * Call this only when an error is reported. It applies one filter, once.
	 *
	 * @param string $type       One of the class constants.
	 * @param string $email      Submitted email, or empty string for required errors.
	 * @param string $domain     Normalized domain, or empty string for required and invalid errors.
	 * @param int    $form_id    CF7 form ID.
	 * @param string $field_name CF7 field name.
	 * @return string Plain-text message.
	 */
	public static function get( $type, $email, $domain, $form_id, $field_name ) {
		$default = self::get_default( $type );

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
				return __( 'Please enter your business email address.', 'business-email-field-for-cf7' );

			case self::INVALID:
				return __( 'Please enter a valid email address.', 'business-email-field-for-cf7' );

			case self::BLOCKED:
				return __( 'Please use your business email address. Personal email providers are not accepted.', 'business-email-field-for-cf7' );

			default:
				return __( 'Please enter an accepted business email address.', 'business-email-field-for-cf7' );
		}
	}
}
