<?php
/**
 * PHPUnit bootstrap with minimal WordPress and Contact Form 7 stand-ins.
 *
 * These stubs let the plugin's classes run without a WordPress install. They
 * implement only what the plugin calls.
 *
 * @package BusinessEmailFieldForCF7
 */


define( 'ABSPATH', __DIR__ . '/' );
define( 'BEFCF7_PLUGIN_DIR', dirname( __DIR__ ) . '/' );
define( 'BEFCF7_MIN_CF7_VERSION', '6.0' );

require_once __DIR__ . '/../vendor/autoload.php';

/*
 * Hooks.
 */

$GLOBALS['befcf7_test_hooks'] = array();
$GLOBALS['befcf7_test_calls'] = array();

function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['befcf7_test_hooks'][ $hook ][ $priority ][] = array( $callback, $accepted_args );
	return true;
}

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	return add_filter( $hook, $callback, $priority, $accepted_args );
}

function apply_filters( $hook, $value, ...$args ) {
	$GLOBALS['befcf7_test_calls'][ $hook ][] = array_merge( array( $value ), $args );

	if ( empty( $GLOBALS['befcf7_test_hooks'][ $hook ] ) ) {
		return $value;
	}

	$callbacks = $GLOBALS['befcf7_test_hooks'][ $hook ];
	ksort( $callbacks );

	foreach ( $callbacks as $list ) {
		foreach ( $list as $item ) {
			list( $callback, $accepted ) = $item;
			$value = call_user_func_array( $callback, array_slice( array_merge( array( $value ), $args ), 0, $accepted ) );
		}
	}

	return $value;
}

function do_action( $hook, ...$args ) {
	$GLOBALS['befcf7_test_calls'][ $hook ][] = $args;

	if ( empty( $GLOBALS['befcf7_test_hooks'][ $hook ] ) ) {
		return;
	}

	foreach ( $GLOBALS['befcf7_test_hooks'][ $hook ] as $list ) {
		foreach ( $list as $item ) {
			list( $callback, $accepted ) = $item;
			call_user_func_array( $callback, array_slice( $args, 0, $accepted ) );
		}
	}
}

/**
 * Removes all hooks and recorded calls.
 */
function befcf7_test_reset_hooks() {
	$GLOBALS['befcf7_test_hooks'] = array();
	$GLOBALS['befcf7_test_calls'] = array();
}

/**
 * Returns the recorded calls of a hook.
 *
 * @param string $hook Hook name.
 * @return array[]
 */
function befcf7_test_calls( $hook ) {
	return $GLOBALS['befcf7_test_calls'][ $hook ] ?? array();
}

/*
 * WordPress functions.
 */

function __( $text, $domain = 'default' ) {
	return $text;
}

function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html_e( $text, $domain = 'default' ) {
	echo esc_html( $text );
}

function wp_strip_all_tags( $text ) {
	$text = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $text );
	return trim( strip_tags( $text ) );
}

function current_user_can( $capability ) {
	return ! empty( $GLOBALS['befcf7_test_can'] );
}

/**
 * Simplified copy of WordPress is_email().
 *
 * @param string $email Email.
 * @return string|false
 */
function is_email( $email ) {
	if ( strlen( $email ) < 6 || strpos( $email, '@', 1 ) === false ) {
		return false;
	}

	list( $local, $domain ) = explode( '@', $email, 2 );

	if ( ! preg_match( '/^[a-zA-Z0-9!#$%&\'*+\/=?^_`{|}~\.-]+$/', $local ) ) {
		return false;
	}

	if ( preg_match( '/\.{2,}/', $domain ) || trim( $domain, " \t\n\r\0\x0B." ) !== $domain ) {
		return false;
	}

	$subs = explode( '.', $domain );

	if ( 2 > count( $subs ) ) {
		return false;
	}

	foreach ( $subs as $sub ) {
		if ( trim( $sub, " \t\n\r\0\x0B-" ) !== $sub || ! preg_match( '/^[a-z0-9-]+$/i', $sub ) ) {
			return false;
		}
	}

	return $email;
}

/*
 * Contact Form 7 functions and classes.
 */

function wpcf7_is_email( $text ) {
	return apply_filters( 'wpcf7_is_email', is_email( $text ), $text );
}

/**
 * Returns the current form's Messages tab value. Set values in
 * $GLOBALS['befcf7_test_form_messages']; unset keys return '' like CF7.
 *
 * @param string $status Message key.
 * @return string
 */
function wpcf7_get_message( $status ) {
	return $GLOBALS['befcf7_test_form_messages'][ $status ] ?? '';
}

function wpcf7_add_form_tag( $types, $callback, $features = '' ) {
	$GLOBALS['befcf7_test_form_tags'] = array( $types, $callback, $features );
}

function wpcf7_get_validation_error( $name ) {
	$errors = $GLOBALS['befcf7_test_validation_errors'] ?? array();

	if ( empty( $errors[ $name ] ) ) {
		return '';
	}

	return sprintf( '<span class="wpcf7-not-valid-tip" id="err-%s">%s</span>', esc_attr( $name ), esc_html( $errors[ $name ] ) );
}

function wpcf7_get_validation_error_reference( $name ) {
	return 'err-' . $name;
}

function wpcf7_form_controls_class( $type, $default_classes = '' ) {
	$type    = trim( $type );
	$classes = array_filter( explode( ' ', $default_classes ) );
	array_unshift( $classes, 'wpcf7-form-control' );

	if ( '*' === substr( $type, -1 ) ) {
		$classes[] = 'wpcf7-' . rtrim( $type, '*' );
		$classes[] = 'wpcf7-validates-as-required';
	} else {
		$classes[] = 'wpcf7-' . $type;
	}

	return implode( ' ', $classes );
}

function wpcf7_get_hangover( $name, $default_value = null ) {
	return $default_value;
}

function wpcf7_format_atts( $atts ) {
	$output = '';

	foreach ( $atts as $name => $value ) {
		if ( false === $value || null === $value || '' === $value && 'value' !== $name ) {
			continue;
		}

		if ( true === $value ) {
			$output .= sprintf( ' %s="%s"', $name, esc_attr( $name ) );
			continue;
		}

		$output .= sprintf( ' %s="%s"', $name, esc_attr( $value ) );
	}

	return trim( $output );
}

/**
 * Minimal form-tag: options are "name:value" or flag strings.
 */
class WPCF7_FormTag {
	public $type;
	public $basetype;
	public $name;
	public $options = array();
	public $values  = array();

	public function __construct( $type, $name, $options = array(), $values = array() ) {
		$this->type     = $type;
		$this->basetype = rtrim( $type, '*' );
		$this->name     = $name;
		$this->options  = $options;
		$this->values   = $values;
	}

	public function is_required() {
		return '*' === substr( $this->type, -1 );
	}

	public function has_option( $name ) {
		return in_array( $name, $this->options, true ) || null !== $this->find( $name );
	}

	public function get_option( $name, $pattern = '', $single = false ) {
		$value = $this->find( $name );

		if ( null === $value ) {
			return $single ? false : array();
		}

		if ( 'signed_int' === $pattern ) {
			$pattern = '-?[0-9]+';
		}

		if ( '' !== $pattern && ! preg_match( '/^(?:' . $pattern . ')$/', $value ) ) {
			return $single ? false : array();
		}

		return $single ? $value : array( $value );
	}

	public function get_id_option() {
		return $this->get_option( 'id', '[-0-9a-zA-Z_]+', true );
	}

	public function get_class_option( $default_classes = '' ) {
		$extra = $this->get_option( 'class', '[-0-9a-zA-Z_]+', true );
		return trim( $default_classes . ' ' . ( $extra ? $extra : '' ) );
	}

	public function get_size_option( $default_value = false ) {
		$size = $this->get_option( 'size', '[0-9]+', true );
		return $size ? $size : $default_value;
	}

	public function get_default_option( $default_value = '' ) {
		return $default_value;
	}

	private function find( $name ) {
		foreach ( $this->options as $option ) {
			if ( 0 === strpos( $option, $name . ':' ) ) {
				return substr( $option, strlen( $name ) + 1 );
			}
		}

		return null;
	}
}

class WPCF7_ContactForm {
	private $id;

	public function __construct( $id ) {
		$this->id = $id;
	}

	public function id() {
		return $this->id;
	}
}

class WPCF7_Submission {
	public static $instance;

	public $posted_data  = array();
	public $contact_form = null;

	public static function get_instance() {
		return self::$instance;
	}

	public function get_posted_data( $name = '' ) {
		return $this->posted_data[ $name ] ?? null;
	}

	public function get_contact_form() {
		return $this->contact_form;
	}
}

class WPCF7_Validation {
	public $invalid_fields = array();

	public function invalidate( $context, $error ) {
		$name = $context instanceof WPCF7_FormTag ? $context->name : (string) $context;

		if ( ! isset( $this->invalid_fields[ $name ] ) ) {
			$this->invalid_fields[ $name ] = $error;
		}
	}

	public function is_valid( $name = null ) {
		return null === $name ? empty( $this->invalid_fields ) : ! isset( $this->invalid_fields[ $name ] );
	}
}

require_once BEFCF7_PLUGIN_DIR . 'includes/class-plugin.php';
spl_autoload_register( array( \BusinessEmailFieldForCF7\Plugin::class, 'autoload' ) );
