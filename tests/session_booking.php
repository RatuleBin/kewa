<?php
/** Run with PHP CLI: php tests/session_booking.php. */
define( 'ABSPATH', __DIR__ . '/' );
set_error_handler( function ( $severity, $message, $file, $line ) { throw new ErrorException( $message, 0, $severity, $file, $line ); } );
function plugin_dir_url( $file ) { return 'https://example.test/plugin/'; }
function plugin_dir_path( $file ) { return dirname( $file ) . '/'; }
function register_activation_hook() {}
function register_deactivation_hook() {}
function add_action() {}
require dirname( __DIR__ ) . '/plugins/session-booking/session-booking.php';
function expect_booking( $condition, $message ) { if ( ! $condition ) { fwrite( STDERR, "FAIL: {$message}\n" ); exit( 1 ); } }
expect_booking( SSB::should_auto_confirm( [ 'price_cents' => 0 ], [ 'auto_confirm' => 1 ] ), 'explicitly free session is confirmed' );
expect_booking( ! SSB::should_auto_confirm( [ 'price_cents' => null ], [ 'auto_confirm' => 1 ] ), 'unpriced session remains pending' );
expect_booking( ! SSB::should_auto_confirm( [], [ 'auto_confirm' => 1 ] ), 'missing price remains pending' );
expect_booking( ! SSB::should_auto_confirm( [ 'price_cents' => 9500 ], [ 'auto_confirm' => 1 ] ), 'paid session remains pending' );
expect_booking( ! SSB::should_auto_confirm( [ 'price_cents' => 0 ], [ 'auto_confirm' => 0 ] ), 'manual approval is respected' );
echo "Session booking confirmation tests passed.\n";
