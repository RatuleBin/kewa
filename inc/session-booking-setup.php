<?php
/** Install the bundled booking plugin only on a fresh, unconfigured site. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function lakecare_setup_session_booking() {
	if ( ! current_user_can( 'install_plugins' ) || ! current_user_can( 'activate_plugins' ) ) { return; }
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	$file = 'session-booking-1-FJQCW9NF2vYM29c4/session-booking.php';
	foreach ( get_plugins() as $path => $plugin ) {
		if ( 'Session Booking' === $plugin['Name'] || $file === $path ) {
			// Do not replace, activate, or migrate someone else's existing installation.
			if ( ! is_plugin_active( $path ) ) {
				set_transient( 'lakecare_booking_setup_notice', 'Session Booking is installed but inactive. Back up and review its version and settings before activating it in Plugins.', WEEK_IN_SECONDS );
			} elseif ( ! empty( $plugin['Version'] ) && version_compare( $plugin['Version'], '1.6.2', '<' ) ) {
				set_transient( 'lakecare_booking_setup_notice', 'An older Session Booking plugin is active. Back up the site and review the bundled 1.6.2 update, which fixes unpriced booking confirmations.', WEEK_IN_SECONDS );
			}
			return;
		}
	}
	global $wpdb;
	$existing_sessions = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 1", 'ssb_session' ) );
	$existing_table = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix . 'ssb_bookings' ) ) );
	if ( get_option( 'ssb_seeded', false ) || false !== get_option( 'ssb_settings', false ) || $existing_sessions || $existing_table || file_exists( WP_PLUGIN_DIR . '/session-booking-1-FJQCW9NF2vYM29c4' ) ) {
		set_transient( 'lakecare_booking_setup_notice', 'Existing Session Booking data was found. Back up the site and review the bundled booking plugin before installing or activating it manually.', WEEK_IN_SECONDS );
		return;
	}
	$package = get_template_directory() . '/bundled-plugins/session-booking.zip';
	if ( ! is_readable( $package ) ) {
		set_transient( 'lakecare_booking_setup_notice', 'The bundled Session Booking package could not be found. Upload the booking plugin manually.', WEEK_IN_SECONDS );
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
	$upgrader = new Plugin_Upgrader( new Automatic_Upgrader_Skin() );
	$installed = $upgrader->install( $package );
	if ( is_wp_error( $installed ) || ! $installed ) {
		set_transient( 'lakecare_booking_setup_notice', 'Session Booking could not be installed automatically. Upload the bundled plugin ZIP manually or ask your host about filesystem permissions.', WEEK_IN_SECONDS );
		return;
	}
	wp_clean_plugins_cache( true );
	if ( ! current_user_can( 'activate_plugin', $file ) ) {
		set_transient( 'lakecare_booking_setup_notice', 'Session Booking was installed but requires an administrator to activate it.', WEEK_IN_SECONDS );
		return;
	}
	$result = activate_plugin( $file );
	if ( is_wp_error( $result ) ) {
		set_transient( 'lakecare_booking_setup_notice', 'Session Booking could not be activated: ' . $result->get_error_message(), WEEK_IN_SECONDS );
		return;
	}
	set_transient( 'lakecare_booking_setup_notice', 'Session Booking was installed. Review Bookings → Settings and Sessions before accepting appointments. Paid and unpriced bookings remain pending; payment is not collected online.', WEEK_IN_SECONDS );
}
add_action( 'after_switch_theme', 'lakecare_setup_session_booking', 20 );

/** On an already active theme, perform the same safe check once on an admin GET. */
function lakecare_booking_setup_on_update() {
	if ( get_option( 'lakecare_booking_bundled_setup_v1' ) || ! current_user_can( 'manage_options' ) || ! current_user_can( 'install_plugins' ) || ! current_user_can( 'activate_plugins' ) ) { return; }
	if ( ( isset( $_SERVER['REQUEST_METHOD'] ) && 'GET' !== $_SERVER['REQUEST_METHOD'] ) || ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) || ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) ) { return; }
	if ( ! add_option( 'lakecare_booking_bundled_setup_v1', 1, '', false ) ) { return; }
	lakecare_setup_session_booking();
}
add_action( 'admin_init', 'lakecare_booking_setup_on_update', 30 );

function lakecare_booking_setup_notice() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$message = get_transient( 'lakecare_booking_setup_notice' );
	if ( ! $message ) { return; }
	delete_transient( 'lakecare_booking_setup_notice' );
	echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
}
add_action( 'admin_notices', 'lakecare_booking_setup_notice' );
