<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$slug = lakecare_snapshot_slug();
$snapshot_content = lakecare_snapshot_content( $slug ); // Run plugin shortcodes before wp_head so their assets are enqueued normally.
get_header();
echo $snapshot_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted repository snapshot markup.
get_footer();
