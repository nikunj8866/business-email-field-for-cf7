<?php
/**
 * Plugin bootstrap.
 *
 * @package BusinessEmailFieldForCF7
 */

namespace BusinessEmailFieldForCF7;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks dependencies, loads classes on demand and registers hooks.
 *
 * On ordinary requests this class only registers hooks. Validation classes and
 * the blocked-domain list load only when a business email value is validated.
 */
final class Plugin {

	/**
	 * Map of class names (without namespace) to file names.
	 *
	 * @var array<string, string>
	 */
	const CLASS_FILES = array(
		'Form_Tag'             => 'class-form-tag.php',
		'Validation'           => 'class-validation.php',
		'Domain_Validator'     => 'class-domain-validator.php',
		'Domain_Rule_Resolver' => 'class-domain-rule-resolver.php',
		'Message_Manager'      => 'class-message-manager.php',
	);

	/**
	 * Starts the plugin.
	 *
	 * @return void
	 */
	public static function init() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );

		add_action( 'plugins_loaded', array( __CLASS__, 'register' ) );
	}

	/**
	 * Loads a plugin class file when the class is first used.
	 *
	 * @param string $class_name Fully qualified class name.
	 * @return void
	 */
	public static function autoload( $class_name ) {
		$prefix = __NAMESPACE__ . '\\';

		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$short = substr( $class_name, strlen( $prefix ) );

		if ( isset( self::CLASS_FILES[ $short ] ) ) {
			require_once __DIR__ . '/' . self::CLASS_FILES[ $short ];
		}
	}

	/**
	 * Registers the CF7 integration when a compatible CF7 version is active.
	 *
	 * Runs on `plugins_loaded`, after Contact Form 7 has defined its constants.
	 *
	 * @return void
	 */
	public static function register() {
		if ( ! self::is_cf7_compatible() ) {
			add_action( 'admin_notices', array( __CLASS__, 'dependency_notice' ) );
			return;
		}

		add_action( 'wpcf7_init', array( Form_Tag::class, 'register' ) );
		add_action( 'wpcf7_admin_init', array( Form_Tag::class, 'register_tag_generator' ), 20 );

		add_filter( 'wpcf7_messages', array( Message_Manager::class, 'register_cf7_messages' ) );

		add_filter( 'wpcf7_validate_business_email', array( Validation::class, 'validate' ), 10, 2 );
		add_filter( 'wpcf7_validate_business_email*', array( Validation::class, 'validate' ), 10, 2 );
	}

	/**
	 * Whether a compatible version of Contact Form 7 is active.
	 *
	 * @return bool
	 */
	public static function is_cf7_compatible() {
		return defined( 'WPCF7_VERSION' )
			&& version_compare( WPCF7_VERSION, BEFCF7_MIN_CF7_VERSION, '>=' );
	}

	/**
	 * Shows an admin notice when Contact Form 7 is missing or too old.
	 *
	 * @return void
	 */
	public static function dependency_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		if ( defined( 'WPCF7_VERSION' ) ) {
			$message = sprintf(
				/* translators: 1: Required Contact Form 7 version. 2: Installed Contact Form 7 version. */
				__( 'Business Email Field for Contact Form 7 requires Contact Form 7 version %1$s or later. You have version %2$s.', 'business-email-field-for-contact-form-7' ),
				BEFCF7_MIN_CF7_VERSION,
				WPCF7_VERSION
			);
		} else {
			$message = __( 'Business Email Field for Contact Form 7 requires the Contact Form 7 plugin to be installed and active.', 'business-email-field-for-contact-form-7' );
		}

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html( $message )
		);
	}
}
