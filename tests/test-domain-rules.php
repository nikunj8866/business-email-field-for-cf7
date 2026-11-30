<?php
/**
 * Tests for Domain_Rule_Resolver.
 *
 * @package BusinessEmailFieldForCF7
 */

use BusinessEmailFieldForCF7\Domain_Rule_Resolver;
use PHPUnit\Framework\TestCase;

/**
 * Rule scopes, precedence and list filters.
 */
class Test_Domain_Rules extends TestCase {

	/**
	 * Resets hooks and cached lists.
	 */
	protected function setUp(): void {
		befcf7_test_reset_hooks();
		Domain_Rule_Resolver::reset();
	}

	/**
	 * Adds a filter that appends a domain to a list.
	 *
	 * @param string   $hook       Hook name.
	 * @param string   $domain     Domain.
	 * @param int|null $form_id    Only for this form.
	 * @param string   $field_name Only for this field.
	 */
	private function add_domain( $hook, $domain, $form_id = null, $field_name = null ) {
		add_filter(
			$hook,
			function ( $domains, $f = null, $n = null ) use ( $domain, $form_id, $field_name ) {
				// Form filters receive no field name, so only check it when given.
				if ( ( null === $form_id || $form_id === $f ) && ( null === $field_name || null === $n || $field_name === $n ) ) {
					$domains[] = $domain;
				}
				return $domains;
			},
			10,
			3
		);
	}

	/**
	 * Predefined domains are blocked globally.
	 */
	public function test_predefined_domains_are_blocked() {
		foreach ( array( 'gmail.com', 'yahoo.co.in', 'mailinator.com' ) as $domain ) {
			$result = Domain_Rule_Resolver::resolve( $domain, 1, 'your-email' );
			$this->assertSame( 'blocked', $result['decision'], $domain );
			$this->assertSame( 'global', $result['scope'] );
			$this->assertSame( $domain, $result['domain'] );
		}
	}

	/**
	 * Unlisted domains have no rule.
	 */
	public function test_unlisted_domain_has_no_rule() {
		$result = Domain_Rule_Resolver::resolve( 'acme-corp.example', 1, 'your-email' );

		$this->assertSame(
			array(
				'decision' => 'no_rule',
				'scope'    => 'none',
				'domain'   => 'acme-corp.example',
			),
			$result
		);
	}

	/**
	 * Matching is exact.
	 */
	public function test_exact_matching() {
		$this->assertSame( 'no_rule', Domain_Rule_Resolver::resolve( 'notgmail-example.com', 1, 'f' )['decision'] );
		$this->assertSame( 'no_rule', Domain_Rule_Resolver::resolve( 'sub.gmail.com', 1, 'f' )['decision'] );
	}

	/**
	 * The global allowed list is empty by default.
	 */
	public function test_default_allowed_list_is_empty() {
		Domain_Rule_Resolver::resolve( 'gmail.com', 1, 'f' );

		$calls = befcf7_test_calls( 'befcf7_allowed_domains' );
		$this->assertCount( 1, $calls );
		$this->assertSame( array(), $calls[0][0] );
	}

	/**
	 * Global allow beats global block.
	 */
	public function test_global_allow_beats_global_block() {
		$this->add_domain( 'befcf7_allowed_domains', 'GMAIL.com' );

		$result = Domain_Rule_Resolver::resolve( 'gmail.com', 1, 'f' );
		$this->assertSame( 'allowed', $result['decision'] );
		$this->assertSame( 'global', $result['scope'] );
	}

	/**
	 * Filters can add and remove predefined domains.
	 */
	public function test_filters_add_and_remove_blocked_domains() {
		$this->add_domain( 'befcf7_blocked_domains', 'personalmail.example' );
		add_filter(
			'befcf7_blocked_domains',
			function ( $domains ) {
				return array_diff( $domains, array( 'yandex.com' ) );
			}
		);

		$this->assertSame( 'blocked', Domain_Rule_Resolver::resolve( 'personalmail.example', 1, 'f' )['decision'] );
		$this->assertSame( 'no_rule', Domain_Rule_Resolver::resolve( 'yandex.com', 1, 'f' )['decision'] );
	}

	/**
	 * A non-array filter result keeps the unfiltered list.
	 */
	public function test_non_array_filter_result_keeps_defaults() {
		add_filter(
			'befcf7_blocked_domains',
			function () {
				return 'oops';
			}
		);

		$this->assertSame( 'blocked', Domain_Rule_Resolver::resolve( 'gmail.com', 1, 'f' )['decision'] );
	}

	/**
	 * Precedence table from the specification.
	 *
	 * @dataProvider precedence_cases
	 *
	 * @param array  $rules    Hook => domain to add.
	 * @param string $decision Expected decision.
	 * @param string $scope    Expected scope.
	 */
	public function test_precedence( $rules, $decision, $scope ) {
		foreach ( $rules as $hook ) {
			$this->add_domain( $hook, 'gmail.com', 7, 'work-email' );
		}

		$result = Domain_Rule_Resolver::resolve( 'gmail.com', 7, 'work-email' );

		$this->assertSame( $decision, $result['decision'] );
		$this->assertSame( $scope, $result['scope'] );
	}

	/**
	 * Precedence cases. Gmail is blocked globally by default.
	 *
	 * @return array[]
	 */
	public function precedence_cases() {
		return array(
			'form allow beats global block'  => array( array( 'befcf7_form_allowed_domains' ), 'allowed', 'form' ),
			'field block beats form allow'   => array( array( 'befcf7_form_allowed_domains', 'befcf7_field_blocked_domains' ), 'blocked', 'field' ),
			'form block beats global allow'  => array( array( 'befcf7_allowed_domains', 'befcf7_form_blocked_domains' ), 'blocked', 'form' ),
			'field allow beats global block' => array( array( 'befcf7_field_allowed_domains' ), 'allowed', 'field' ),
			'field allow beats field block'  => array( array( 'befcf7_field_blocked_domains', 'befcf7_field_allowed_domains' ), 'allowed', 'field' ),
			'form allow beats form block'    => array( array( 'befcf7_form_blocked_domains', 'befcf7_form_allowed_domains' ), 'allowed', 'form' ),
		);
	}

	/**
	 * Form and field filters receive the documented arguments.
	 */
	public function test_scoped_filters_receive_context() {
		Domain_Rule_Resolver::resolve( 'acme.example', 12, 'work-email' );

		$this->assertSame( array( array(), 12, 'work-email' ), befcf7_test_calls( 'befcf7_field_allowed_domains' )[0] );
		$this->assertSame( array( array(), 12, 'work-email' ), befcf7_test_calls( 'befcf7_field_blocked_domains' )[0] );
		$this->assertSame( array( array(), 12 ), befcf7_test_calls( 'befcf7_form_allowed_domains' )[0] );
		$this->assertSame( array( array(), 12 ), befcf7_test_calls( 'befcf7_form_blocked_domains' )[0] );
		$this->assertCount( 1, befcf7_test_calls( 'befcf7_blocked_domains' )[0] );
	}

	/**
	 * Lists are built once per request and scope, and forms resolve independently.
	 */
	public function test_lists_are_cached_per_scope() {
		$this->add_domain( 'befcf7_form_allowed_domains', 'gmail.com', 1 );

		$this->assertSame( 'allowed', Domain_Rule_Resolver::resolve( 'gmail.com', 1, 'a' )['decision'] );
		$this->assertSame( 'blocked', Domain_Rule_Resolver::resolve( 'gmail.com', 2, 'a' )['decision'] );
		$this->assertSame( 'allowed', Domain_Rule_Resolver::resolve( 'gmail.com', 1, 'b' )['decision'] );
		Domain_Rule_Resolver::resolve( 'yahoo.com', 1, 'a' );

		$this->assertCount( 1, befcf7_test_calls( 'befcf7_blocked_domains' ) );
		$this->assertCount( 2, befcf7_test_calls( 'befcf7_form_allowed_domains' ) );
		$this->assertCount( 3, befcf7_test_calls( 'befcf7_field_allowed_domains' ) );
	}
}
