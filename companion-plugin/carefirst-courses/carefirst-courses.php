<?php
/**
 * Plugin Name: CareFirst Courses
 * Description: The learning system for CareFirst Academy. Sell and deliver online courses. Build courses in WordPress, accept payments with Stripe Checkout, enroll students automatically, and manage student records, payments and progress from the admin.
 * Version: 1.0.6
 * Author: CareFirst Academy
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * Text Domain: carefirst-courses
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! defined( 'CAREFIRST_LMS_VERSION' ) ) {
	define( 'CAREFIRST_LMS_VERSION', '1.0.6' );
}
if ( ! defined( 'CAREFIRST_LMS_FILE' ) ) {
	define( 'CAREFIRST_LMS_FILE', __FILE__ );
}
if ( ! defined( 'CAREFIRST_LMS_DIR' ) ) {
	define( 'CAREFIRST_LMS_DIR', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'CAREFIRST_LMS_URL' ) ) {
	$carefirst_lms_url = defined( 'CAREFIRST_LMS_THEME_MODE' ) && CAREFIRST_LMS_THEME_MODE
		? trailingslashit( get_template_directory_uri() ) . 'companion-plugin/carefirst-courses/'
		: plugin_dir_url( __FILE__ );
	define( 'CAREFIRST_LMS_URL', $carefirst_lms_url );
}

require_once CAREFIRST_LMS_DIR . 'includes/helpers.php';
require_once CAREFIRST_LMS_DIR . 'includes/db.php';
require_once CAREFIRST_LMS_DIR . 'includes/access.php';
require_once CAREFIRST_LMS_DIR . 'includes/post-types.php';
require_once CAREFIRST_LMS_DIR . 'includes/stripe.php';
require_once CAREFIRST_LMS_DIR . 'includes/rest.php';
require_once CAREFIRST_LMS_DIR . 'includes/frontend.php';
require_once CAREFIRST_LMS_DIR . 'includes/dashboard.php';
require_once CAREFIRST_LMS_DIR . 'includes/import.php';
require_once CAREFIRST_LMS_DIR . 'includes/reviews.php';
if ( is_admin() ) {
	require_once CAREFIRST_LMS_DIR . 'includes/admin-settings.php';
	require_once CAREFIRST_LMS_DIR . 'includes/admin-students.php';
	require_once CAREFIRST_LMS_DIR . 'includes/admin-reviews.php';
}

function carefirst_lms_activate() {
	carefirst_lms_install_tables();
	carefirst_lms_register_role();
	carefirst_lms_register_course_post_type();
	carefirst_lms_ensure_dashboard_page();
	flush_rewrite_rules();
}

/** Keep the database and payment-safety defaults up to date after plugin/theme updates. */
function carefirst_lms_maybe_upgrade() {
	if ( get_option( 'carefirst_lms_db_version' ) !== CAREFIRST_LMS_VERSION ) {
		carefirst_lms_install_tables();
		carefirst_lms_register_role();
	}

	if ( '1' !== get_option( 'carefirst_lms_payment_safety_version' ) ) {
		$settings = get_option( 'carefirst_lms_settings', array() );
		if ( is_array( $settings ) && ( ! isset( $settings['payment_mode'] ) || 'auto' === $settings['payment_mode'] ) ) {
			$settings['payment_mode'] = 'stripe';
			update_option( 'carefirst_lms_settings', $settings );
		}
		update_option( 'carefirst_lms_payment_safety_version', '1' );
	}
}

if ( defined( 'CAREFIRST_LMS_THEME_MODE' ) && CAREFIRST_LMS_THEME_MODE ) {
	// Theme code loads after plugins_loaded, so initialize the version checks now.
	if ( get_option( 'carefirst_lms_db_version' ) !== CAREFIRST_LMS_VERSION ) {
		carefirst_lms_activate();
	}
	carefirst_lms_maybe_upgrade();
} else {
	register_activation_hook( __FILE__, 'carefirst_lms_activate' );
	add_action( 'plugins_loaded', 'carefirst_lms_maybe_upgrade' );
}

// Make sure the Student Dashboard page exists (after a plugin update or if the page was deleted).
add_action( 'init', function () {
	if ( get_option( 'carefirst_lms_page_checked' ) !== CAREFIRST_LMS_VERSION ) {
		carefirst_lms_ensure_dashboard_page();
		update_option( 'carefirst_lms_page_checked', CAREFIRST_LMS_VERSION );
	}
}, 20 );
