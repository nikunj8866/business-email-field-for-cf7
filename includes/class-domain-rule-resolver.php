<?php
/**
 * Domain rule resolver.
 *
 * @package BusinessEmailFieldForCF7
 */

namespace BusinessEmailFieldForCF7;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the global, form and field domain lists and decides whether a domain
 * is allowed, blocked or has no rule.
 *
 * Scopes are checked from most to least specific: field, form, global. Within
 * a scope, an allowed domain wins over a blocked domain. The first explicit
 * decision is returned.
 */
final class Domain_Rule_Resolver {

	const ALLOWED = 'allowed';
	const BLOCKED = 'blocked';
	const NO_RULE = 'no_rule';

	/**
	 * Lookup tables built during this request, keyed by cache key.
	 *
	 * @var array<string, array<string, true>>
	 */
	private static $cache = array();

	/**
	 * Resolves the rule for a domain.
	 *
	 * @param string $domain     Normalized domain.
	 * @param int    $form_id    CF7 form ID.
	 * @param string $field_name CF7 field name.
	 * @return array{decision: string, scope: string, domain: string}
	 */
	public static function resolve( $domain, $form_id, $field_name ) {
		$scopes = array(
			'field'  => array( 'field', $form_id, $field_name ),
			'form'   => array( 'form', $form_id, $field_name ),
			'global' => array( 'global', $form_id, $field_name ),
		);

		foreach ( $scopes as $scope => $args ) {
			if ( isset( self::get_list( 'allowed', ...$args )[ $domain ] ) ) {
				return self::result( self::ALLOWED, $scope, $domain );
			}

			if ( isset( self::get_list( 'blocked', ...$args )[ $domain ] ) ) {
				return self::result( self::BLOCKED, $scope, $domain );
			}
		}

		return self::result( self::NO_RULE, 'none', $domain );
	}

	/**
	 * Clears lists built during this request.
	 *
	 * Intended for tests and long-running processes.
	 *
	 * @return void
	 */
	public static function reset() {
		self::$cache = array();
	}

	/**
	 * Returns the lookup table for one list, building it once per request.
	 *
	 * @param string $type       `allowed` or `blocked`.
	 * @param string $scope      `global`, `form` or `field`.
	 * @param int    $form_id    CF7 form ID.
	 * @param string $field_name CF7 field name.
	 * @return array<string, true>
	 */
	private static function get_list( $type, $scope, $form_id, $field_name ) {
		switch ( $scope ) {
			case 'field':
				$key = "field|{$type}|{$form_id}|{$field_name}";
				break;
			case 'form':
				$key = "form|{$type}|{$form_id}";
				break;
			default:
				$key = "global|{$type}";
		}

		if ( ! isset( self::$cache[ $key ] ) ) {
			self::$cache[ $key ] = self::build_list( $type, $scope, $form_id, $field_name );
		}

		return self::$cache[ $key ];
	}

	/**
	 * Applies the list filter and returns a normalized lookup table.
	 *
	 * If a filter returns something other than an array, the unfiltered list
	 * is used so that a coding mistake cannot unblock every domain.
	 *
	 * @param string $type       `allowed` or `blocked`.
	 * @param string $scope      `global`, `form` or `field`.
	 * @param int    $form_id    CF7 form ID.
	 * @param string $field_name CF7 field name.
	 * @return array<string, true>
	 */
	private static function build_list( $type, $scope, $form_id, $field_name ) {
		$is_default_blocked = ( 'global' === $scope && 'blocked' === $type );
		$defaults           = $is_default_blocked ? self::get_default_blocked_domains() : array();

		switch ( $scope ) {
			case 'field':
				/**
				 * Filters the allowed or blocked domains for one field of one form.
				 *
				 * The hook name is `befcf7_field_allowed_domains` or
				 * `befcf7_field_blocked_domains`. Runs once per request, form and
				 * field, during validation.
				 *
				 * @since 1.0.0
				 *
				 * @param string[] $domains    Domains. Empty by default.
				 * @param int      $form_id    CF7 form ID.
				 * @param string   $field_name CF7 field name.
				 */
				$domains = apply_filters( "befcf7_field_{$type}_domains", $defaults, $form_id, $field_name );
				break;

			case 'form':
				/**
				 * Filters the allowed or blocked domains for one form.
				 *
				 * The hook name is `befcf7_form_allowed_domains` or
				 * `befcf7_form_blocked_domains`. Runs once per request and form,
				 * during validation.
				 *
				 * @since 1.0.0
				 *
				 * @param string[] $domains Domains. Empty by default.
				 * @param int      $form_id CF7 form ID.
				 */
				$domains = apply_filters( "befcf7_form_{$type}_domains", $defaults, $form_id );
				break;

			default:
				/**
				 * Filters the global allowed or blocked domains.
				 *
				 * The hook name is `befcf7_allowed_domains` (empty by default) or
				 * `befcf7_blocked_domains` (the predefined list). Runs once per
				 * request, during validation.
				 *
				 * @since 1.0.0
				 *
				 * @param string[] $domains Domains.
				 */
				$domains = apply_filters( "befcf7_{$type}_domains", $defaults );
		}

		if ( ! is_array( $domains ) ) {
			$domains = $defaults;
		}

		// The predefined list is already normalized; skip the work if unchanged.
		if ( $is_default_blocked && $domains === $defaults ) {
			return array_fill_keys( $defaults, true );
		}

		return Domain_Validator::to_lookup( $domains );
	}

	/**
	 * Loads the predefined blocked-domain list.
	 *
	 * @return string[]
	 */
	private static function get_default_blocked_domains() {
		$domains = require __DIR__ . '/data/blocked-domains.php';

		return is_array( $domains ) ? $domains : array();
	}

	/**
	 * Builds a resolver result.
	 *
	 * @param string $decision `allowed`, `blocked` or `no_rule`.
	 * @param string $scope    `field`, `form`, `global` or `none`.
	 * @param string $domain   Normalized domain.
	 * @return array{decision: string, scope: string, domain: string}
	 */
	private static function result( $decision, $scope, $domain ) {
		return array(
			'decision' => $decision,
			'scope'    => $scope,
			'domain'   => $domain,
		);
	}
}
