<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$slug = lakecare_snapshot_slug();
$snapshot_content = lakecare_snapshot_content( $slug ); // Run plugin shortcodes before wp_head so their assets are enqueued normally.
$has_shared_chrome = lakecare_snapshot_has_shared_chrome( $slug );
get_header();
if ( $has_shared_chrome ) { get_template_part( 'template-parts/site-header' ); }
echo $snapshot_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted repository snapshot markup.
if ( $has_shared_chrome ) { get_template_part( 'template-parts/site-footer' ); }
get_footer();
