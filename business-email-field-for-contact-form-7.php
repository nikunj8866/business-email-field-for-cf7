<?php
/**
 * Plugin Name:       Business Email Field for Contact Form 7
 * Description:       Adds a Business Email field to Contact Form 7 that rejects personal and temporary email domains.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Requires Plugins:  contact-form-7
 * Author:            Nikunj Hatkar
 * Author URI:        https://profiles.wordpress.org/nikunj8866/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       business-email-field-for-contact-form-7
 *
 * @package BusinessEmailFieldForCF7
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BEFCF7_VERSION', '1.0.0' );
define( 'BEFCF7_PLUGIN_FILE', __FILE__ );
define( 'BEFCF7_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BEFCF7_MIN_CF7_VERSION', '6.0' );

require_once BEFCF7_PLUGIN_DIR . 'includes/class-plugin.php';

\BusinessEmailFieldForCF7\Plugin::init();
