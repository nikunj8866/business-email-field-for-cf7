<?php
/**
 * Email and domain syntax checks.
 *
 * @package BusinessEmailFieldForCF7
 */

namespace BusinessEmailFieldForCF7;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates email and domain syntax, normalizes domains and sanitizes domain
 * lists. Has no knowledge of CF7 forms, rules or messages.
 */
final class Domain_Validator {

	/**
	 * Maximum length of an email address.
	 */
	const MAX_EMAIL_LENGTH = 254;

	/**
	 * Maximum length of a domain name.
	 */
	const MAX_DOMAIN_LENGTH = 253;

	/**
	 * Pattern for a lowercase ASCII domain name.
	 */
	const DOMAIN_PATTERN = '/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+(?=[a-z0-9-]*[a-z])[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/D';

	/**
	 * Returns the normalized domain of a submitted email address.
	 *
	 * Checks, in order: type, length, non-ASCII characters in the domain,
	 * email syntax, and domain format.
	 *
	 * @param mixed $email Submitted value.
	 * @return string Normalized domain, or an empty string when the value is invalid.
	 */
	public static function get_email_domain( $email ) {
		if ( ! is_string( $email ) || strlen( $email ) > self::MAX_EMAIL_LENGTH ) {
			return '';
		}

		$email = trim( $email );
		$at    = strrpos( $email, '@' );

		if ( false === $at ) {
			return '';
		}

		if ( preg_match( '/[^\x00-\x7F]/', substr( $email, $at + 1 ) ) ) {
			return '';
		}

		if ( ! self::is_email( $email ) ) {
			return '';
		}

		return self::normalize_domain( substr( $email, $at + 1 ) );
	}

	/**
	 * Normalizes a domain and checks its format.
	 *
	 * Accepts ASCII domains only. Internationalized domains must be given in
	 * Punycode (`xn--`) form.
	 *
	 * @param mixed $domain Domain name.
	 * @return string Lowercase domain, or an empty string when the format is invalid.
	 */
	public static function normalize_domain( $domain ) {
		if ( ! is_string( $domain ) ) {
			return '';
		}

		$domain = strtolower( trim( $domain ) );

		if ( '' === $domain || strlen( $domain ) > self::MAX_DOMAIN_LENGTH ) {
			return '';
		}

		// Two or more dot-separated labels of 1-63 letters, digits or inner
		// hyphens. The top-level domain must contain a letter.
		if ( ! preg_match( self::DOMAIN_PATTERN, $domain ) ) {
			return '';
		}

		return $domain;
	}

	/**
	 * Turns a list of domains into a lookup table keyed by normalized domain.
	 *
	 * Invalid and non-string entries are ignored.
	 *
	 * @param array<mixed> $domains Domain names.
	 * @return array<string, true>
	 */
	public static function to_lookup( array $domains ) {
		$lookup = array();

		foreach ( $domains as $domain ) {
			$domain = self::normalize_domain( $domain );

			if ( '' !== $domain ) {
				$lookup[ $domain ] = true;
			}
		}

		return $lookup;
	}

	/**
	 * Checks email syntax the same way the CF7 email field does.
	 *
	 * @param string $email Email address.
	 * @return bool
	 */
	private static function is_email( $email ) {
		if ( function_exists( 'wpcf7_is_email' ) ) {
			return (bool) wpcf7_is_email( $email );
		}

		return (bool) is_email( $email );
	}
}
