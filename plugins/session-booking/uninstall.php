<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Removes the bookings table and saved settings.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}ssb_bookings" ); // phpcs:ignore WordPress.DB
delete_option( 'ssb_settings' );
delete_option( 'ssb_seeded' );
delete_option( 'ssb_emails' );
delete_option( 'ssb_reminded' );
wp_clear_scheduled_hook( 'ssb_send_reminders' );
$ssb_ids = get_posts( [ 'post_type' => 'ssb_session', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ] );
foreach ( $ssb_ids as $ssb_id ) {
	wp_delete_post( $ssb_id, true );
}
