<?php
/** LakeCare theme recreated from the repository's current WordPress-rendered page files. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Use the LakeCare logo as the browser and home-screen icon sitewide. */
function lakecare_site_icon_tags( $tags = array() ) {
	$base = get_template_directory_uri() . '/assets/images/site-icon/';
	return array(
		'<link rel="icon" type="image/png" sizes="32x32" href="' . esc_url( $base . 'lakecare-icon-32.png' ) . '">',
		'<link rel="icon" type="image/png" sizes="512x512" href="' . esc_url( $base . 'lakecare-icon-512.png' ) . '">',
		'<link rel="apple-touch-icon" sizes="180x180" href="' . esc_url( $base . 'lakecare-icon-180.png' ) . '">',
	);
}
// WordPress invokes this filter when a Site Icon has already been configured.
add_filter( 'site_icon_meta_tags', 'lakecare_site_icon_tags' );

/** Output the same icons when WordPress has no configured Site Icon. */
function lakecare_fallback_site_icon() {
	if ( has_site_icon() ) { return; }
	foreach ( lakecare_site_icon_tags() as $tag ) { echo $tag . "\n"; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- URLs are escaped in lakecare_site_icon_tags().
}
add_action( 'wp_head', 'lakecare_fallback_site_icon', 99 );
add_action( 'login_head', 'lakecare_fallback_site_icon', 99 );

/** Schedule a daily cleanup of expired WordPress transients (not active page/object caches). */
function lakecare_schedule_cache_cleanup() {
	if ( ! wp_next_scheduled( 'lakecare_daily_cache_cleanup' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'lakecare_daily_cache_cleanup' );
	}
}
add_action( 'init', 'lakecare_schedule_cache_cleanup' );
add_action( 'after_switch_theme', 'lakecare_schedule_cache_cleanup' );

/** Delete expired transient values and their timeout markers from the current site's options table. */
function lakecare_cleanup_expired_transients() {
	global $wpdb;
	$now = time();
	$options = $wpdb->options;
	$wpdb->query(
		$wpdb->prepare(
			"DELETE timeout_row, value_row
			FROM {$options} AS timeout_row
			LEFT JOIN {$options} AS value_row
				ON value_row.option_name = REPLACE(timeout_row.option_name, '_transient_timeout_', '_transient_')
			WHERE timeout_row.option_name LIKE %s
			AND CAST(timeout_row.option_value AS UNSIGNED) < %d",
			$wpdb->esc_like( '_transient_timeout_' ) . '%',
			$now
		)
	);
	// Site transients live in sitemeta on multisite and options on single-site installs.
	if ( is_multisite() ) {
		$wpdb->query(
			$wpdb->prepare(
				"DELETE timeout_row, value_row
				FROM {$wpdb->sitemeta} AS timeout_row
				LEFT JOIN {$wpdb->sitemeta} AS value_row
					ON value_row.meta_key = REPLACE(timeout_row.meta_key, '_site_transient_timeout_', '_site_transient_')
					AND value_row.site_id = timeout_row.site_id
				WHERE timeout_row.meta_key LIKE %s
				AND CAST(timeout_row.meta_value AS UNSIGNED) < %d",
				$wpdb->esc_like( '_site_transient_timeout_' ) . '%',
				$now
			)
		);
	} else {
		$wpdb->query(
			$wpdb->prepare(
				"DELETE timeout_row, value_row
				FROM {$options} AS timeout_row
				LEFT JOIN {$options} AS value_row
					ON value_row.option_name = REPLACE(timeout_row.option_name, '_site_transient_timeout_', '_site_transient_')
				WHERE timeout_row.option_name LIKE %s
				AND CAST(timeout_row.option_value AS UNSIGNED) < %d",
				$wpdb->esc_like( '_site_transient_timeout_' ) . '%',
				$now
			)
		);
	}
}
add_action( 'lakecare_daily_cache_cleanup', 'lakecare_cleanup_expired_transients' );

/** Purge known runtime caches without touching posts, users, sessions, or form submissions. */
function lakecare_purge_runtime_caches() {
	$cleared = array();
	if ( function_exists( 'wp_cache_flush' ) && wp_cache_flush() ) { $cleared[] = 'WordPress object cache'; }
	if ( function_exists( 'rocket_clean_domain' ) ) { rocket_clean_domain(); $cleared[] = 'WP Rocket page cache'; }
	if ( function_exists( 'w3tc_flush_all' ) ) { w3tc_flush_all(); $cleared[] = 'W3 Total Cache'; }
	if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); $cleared[] = 'WP Super Cache'; }
	if ( class_exists( 'autoptimizeCache' ) && is_callable( array( 'autoptimizeCache', 'clearall' ) ) ) { autoptimizeCache::clearall(); $cleared[] = 'Autoptimize cache'; }
	do_action( 'litespeed_purge_all' );
	$cleared[] = 'LiteSpeed cache purge request';
	lakecare_cleanup_expired_transients();
	$cleared[] = 'Expired WordPress transients';
	return $cleared;
}

function lakecare_cache_auto_clean_enabled() {
	return '1' === (string) get_option( 'lakecare_auto_cache_clean', '1' );
}

/** Purge runtime caches when this theme is updated, if automatic cache cleaning is enabled. */
function lakecare_cache_clean_after_theme_update( $upgrader, $hook_extra ) {
	unset( $upgrader );
	if ( ! lakecare_cache_auto_clean_enabled() || empty( $hook_extra['action'] ) || 'update' !== $hook_extra['action'] || empty( $hook_extra['type'] ) || 'theme' !== $hook_extra['type'] ) { return; }
	$stylesheet = get_option( 'stylesheet' );
	if ( empty( $hook_extra['themes'] ) || ! in_array( $stylesheet, (array) $hook_extra['themes'], true ) ) { return; }
	lakecare_purge_runtime_caches();
}
add_action( 'upgrader_process_complete', 'lakecare_cache_clean_after_theme_update', 10, 2 );
function lakecare_cache_clean_after_theme_switch() {
	if ( lakecare_cache_auto_clean_enabled() ) { lakecare_purge_runtime_caches(); }
}
add_action( 'after_switch_theme', 'lakecare_cache_clean_after_theme_switch', 20 );

function lakecare_add_cache_cleaner_page() {
	add_theme_page( 'Cache Cleaner', 'Cache Cleaner', 'manage_options', 'lakecare-cache-cleaner', 'lakecare_render_cache_cleaner_page' );
}
add_action( 'admin_menu', 'lakecare_add_cache_cleaner_page' );

function lakecare_render_cache_cleaner_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$enabled = lakecare_cache_auto_clean_enabled();
	$notice = isset( $_GET['lakecare_cache_cleaned'] ) ? sanitize_text_field( wp_unslash( $_GET['lakecare_cache_cleaned'] ) ) : '';
	?>
	<div class="wrap">
		<h1>LakeCare Cache Cleaner</h1>
		<p>Clear supported page/object caches and expired WordPress transients. This does not remove content, accounts, bookings, course progress, or form submissions.</p>
		<?php if ( '1' === $notice ) : ?><div class="notice notice-success is-dismissible"><p>Cache cleanup completed.</p></div><?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="lakecare_save_cache_cleaner">
			<?php wp_nonce_field( 'lakecare_save_cache_cleaner' ); ?>
			<label><input type="checkbox" name="auto_clean" value="1" <?php checked( $enabled ); ?>> Automatically purge supported caches after this theme is updated</label>
			<p class="submit"><button class="button button-primary" type="submit">Save setting</button></p>
		</form>
		<hr>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="lakecare_run_cache_cleaner">
			<?php wp_nonce_field( 'lakecare_run_cache_cleaner' ); ?>
			<p><button class="button" type="submit">Clean caches now</button></p>
		</form>
		<p class="description">Expired transients are also removed daily by WordPress Cron. Automatic page-cache purging runs after a LakeCare theme update when enabled.</p>
	</div>
	<?php
}

function lakecare_save_cache_cleaner_setting() {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You are not allowed to manage cache settings.', 'lakecare-fresh' ) ); }
	check_admin_referer( 'lakecare_save_cache_cleaner' );
	update_option( 'lakecare_auto_cache_clean', isset( $_POST['auto_clean'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['auto_clean'] ) ) ? '1' : '0' );
	wp_safe_redirect( add_query_arg( array( 'page' => 'lakecare-cache-cleaner', 'settings-updated' => '1' ), admin_url( 'themes.php' ) ) );
	exit;
}
add_action( 'admin_post_lakecare_save_cache_cleaner', 'lakecare_save_cache_cleaner_setting' );

function lakecare_run_cache_cleaner() {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You are not allowed to clean caches.', 'lakecare-fresh' ) ); }
	check_admin_referer( 'lakecare_run_cache_cleaner' );
	lakecare_purge_runtime_caches();
	wp_safe_redirect( add_query_arg( array( 'page' => 'lakecare-cache-cleaner', 'lakecare_cache_cleaned' => '1' ), admin_url( 'themes.php' ) ) );
	exit;
}
add_action( 'admin_post_lakecare_run_cache_cleaner', 'lakecare_run_cache_cleaner' );

/** Remove the scheduled task when the theme is switched off. */
function lakecare_unschedule_cache_cleanup() {
	wp_clear_scheduled_hook( 'lakecare_daily_cache_cleanup' );
}
add_action( 'switch_theme', 'lakecare_unschedule_cache_cleanup' );

function lakecare_snapshot_pages() {
	return array(
		'home' => array( 'title' => 'LakeCare', 'classes' => array( 'home', 'wp-singular', 'page-template-default', 'page', 'page-id-251', 'wp-embed-responsive', 'wp-theme-hello-elementor', 'gutenkit', 'gutenkit-frontend', 'hello-elementor-default', 'elementor-default', 'elementor-kit-13', 'elementor-page', 'elementor-page-251' ) ),
		'our-team' => array( 'title' => 'Our Team', 'classes' => array( 'wp-singular', 'page', 'wp-embed-responsive', 'gutenkit', 'gutenkit-frontend', 'elementor-default', 'elementor-kit-13' ) ),
		'about-us' => array( 'title' => 'About Us', 'classes' => array( 'wp-singular', 'page-template', 'page-template-elementor_header_footer', 'page', 'page-id-1669', 'wp-embed-responsive', 'wp-theme-hello-elementor', 'gutenkit', 'gutenkit-frontend', 'hello-elementor-default', 'elementor-default', 'elementor-template-full-width', 'elementor-kit-13', 'elementor-page', 'elementor-page-1669' ) ),
		'booking-now' => array( 'title' => 'Booking Now', 'classes' => array( 'wp-singular', 'page-template', 'page-template-elementor_header_footer', 'page', 'page-id-26', 'wp-embed-responsive', 'wp-theme-hello-elementor', 'gutenkit', 'gutenkit-frontend', 'hello-elementor-default', 'elementor-default', 'elementor-template-full-width', 'elementor-kit-13', 'elementor-page', 'elementor-page-26' ) ),
		'care-advocacy' => array( 'title' => 'Care Advocacy', 'classes' => array( 'wp-singular', 'page-template-default', 'page', 'page-id-239', 'wp-embed-responsive', 'wp-theme-hello-elementor', 'gutenkit', 'gutenkit-frontend', 'hello-elementor-default', 'elementor-default', 'elementor-kit-13', 'elementor-page', 'elementor-page-239' ) ),
		'care-law-school' => array( 'title' => 'CARE Law School', 'classes' => array( 'wp-singular', 'page-template-default', 'page', 'page-care-law-school', 'wp-embed-responsive', 'wp-theme-hello-elementor', 'elementor-default', 'elementor-kit-13' ) ),
		'matters-of-the-heart' => array( 'title' => 'Matters of the Heart', 'classes' => array( 'wp-singular', 'page-template-default', 'page', 'page-matters-of-the-heart', 'wp-embed-responsive', 'wp-theme-hello-elementor', 'gutenkit', 'gutenkit-frontend', 'hello-elementor-default', 'elementor-default', 'elementor-kit-13' ) ),
		'care-community-youth' => array( 'title' => 'CARE Community Youth', 'classes' => array( 'wp-singular', 'page-template', 'page-template-elementor_header_footer', 'page', 'page-id-3216', 'wp-embed-responsive', 'wp-theme-hello-elementor', 'gutenkit', 'gutenkit-frontend', 'hello-elementor-default', 'elementor-default', 'elementor-template-full-width', 'elementor-kit-13', 'elementor-page', 'elementor-page-3216' ) ),
		'care-faith-youth' => array( 'title' => 'CARE Faith Youth', 'classes' => array( 'wp-singular', 'page-template', 'page-template-elementor_header_footer', 'page', 'page-id-3188', 'wp-embed-responsive', 'wp-theme-hello-elementor', 'gutenkit', 'gutenkit-frontend', 'hello-elementor-default', 'elementor-default', 'elementor-template-full-width', 'elementor-kit-13', 'elementor-page', 'elementor-page-3188' ) ),
		'care-media' => array( 'title' => 'CARE Media', 'classes' => array( 'wp-singular', 'page-template', 'page-template-elementor_header_footer', 'page', 'page-id-4265', 'wp-embed-responsive', 'wp-theme-hello-elementor', 'gutenkit', 'gutenkit-frontend', 'hello-elementor-default', 'elementor-default', 'elementor-template-full-width', 'elementor-kit-13', 'elementor-page', 'elementor-page-4265' ) ),
		'care-next' => array( 'title' => 'Care Next', 'classes' => array( 'wp-singular', 'page-template', 'page-template-elementor_header_footer', 'page', 'page-id-2276', 'wp-embed-responsive', 'wp-theme-hello-elementor', 'gutenkit', 'gutenkit-frontend', 'hello-elementor-default', 'elementor-default', 'elementor-template-full-width', 'elementor-kit-13', 'elementor-page', 'elementor-page-2276' ) ),
		'carefirst-academy' => array( 'title' => 'Carefirst Academy', 'classes' => array( 'wp-singular', 'page-template-default', 'page', 'page-id-2555', 'wp-embed-responsive', 'wp-theme-hello-elementor', 'gutenkit', 'gutenkit-frontend', 'hello-elementor-default', 'elementor-default', 'elementor-kit-13', 'elementor-page', 'elementor-page-2555' ) ),
		'contact-us' => array( 'title' => 'Contact Us', 'classes' => array( 'wp-singular', 'page-template-default', 'page', 'page-id-2597', 'wp-embed-responsive', 'wp-theme-hello-elementor', 'gutenkit', 'gutenkit-frontend', 'hello-elementor-default', 'elementor-default', 'elementor-kit-13', 'elementor-page', 'elementor-page-2597' ) ),
		'lake-care' => array( 'title' => 'LakeCare', 'classes' => array( 'wp-singular', 'page-template-default', 'page', 'page-id-742', 'wp-embed-responsive', 'wp-theme-hello-elementor', 'gutenkit', 'gutenkit-frontend', 'hello-elementor-default', 'elementor-default', 'elementor-kit-13', 'elementor-page', 'elementor-page-742' ) ),
		'partnership' => array( 'title' => 'Partnership', 'classes' => array( 'wp-singular', 'page-template-default', 'page', 'page-id-2809', 'wp-embed-responsive', 'wp-theme-hello-elementor', 'gutenkit', 'gutenkit-frontend', 'hello-elementor-default', 'elementor-default', 'elementor-kit-13', 'elementor-page', 'elementor-page-2809' ) ),
		'privacy-policy' => array( 'title' => 'Privacy Policy', 'classes' => array( 'privacy-policy', 'wp-singular', 'page-template', 'page-template-elementor_header_footer', 'page', 'page-id-3', 'wp-embed-responsive', 'wp-theme-hello-elementor', 'gutenkit', 'gutenkit-frontend', 'hello-elementor-default', 'elementor-default', 'elementor-template-full-width', 'elementor-kit-13', 'elementor-page', 'elementor-page-3' ) ),
		'student-dashboard' => array( 'title' => 'My learning · LakeCare', 'classes' => array( 'wp-singular', 'page-template-default', 'page', 'page-id-4398', 'wp-embed-responsive', 'wp-theme-hello-elementor', 'cfd-body-page', 'gutenkit', 'gutenkit-frontend', 'hello-elementor-default', 'elementor-default', 'elementor-kit-13' ) ),
		'student-login' => array( 'title' => 'Student Login', 'classes' => array( 'wp-singular', 'page-template', 'page-template-elementor_header_footer', 'page', 'page-id-4544', 'wp-embed-responsive', 'wp-theme-hello-elementor', 'gutenkit', 'gutenkit-frontend', 'hello-elementor-default', 'elementor-default', 'elementor-template-full-width', 'elementor-kit-13', 'elementor-page', 'elementor-page-4544' ) ),
		'student-password-reset' => array( 'title' => 'Reset Your Password', 'classes' => array( 'wp-singular', 'page-template-default', 'page', 'page-student-password-reset' ) ),
	);
}

function lakecare_snapshot_slug() {
	if ( is_front_page() ) { return 'home'; }
	$object = get_queried_object();
	return ( $object instanceof WP_Post ) ? sanitize_title( $object->post_name ) : '';
}

function lakecare_snapshot_add_source_body_classes( $classes ) {
	$slug = lakecare_snapshot_slug();
	$pages = lakecare_snapshot_pages();
	if ( isset( $pages[ $slug ]['classes'] ) ) {
		$classes = array_merge( $classes, $pages[ $slug ]['classes'] );
	}
	return array_values( array_unique( $classes ) );
}
add_filter( 'body_class', 'lakecare_snapshot_add_source_body_classes', 20 );

function lakecare_snapshot_document_title( $title ) {
	$slug = lakecare_snapshot_slug();
	$pages = lakecare_snapshot_pages();
	if ( ! isset( $pages[ $slug ]['title'] ) ) { return $title; }
	if ( 'home' === $slug ) { return 'LakeCare'; }
	if ( 'student-dashboard' === $slug ) { return 'My learning · LakeCare'; }
	return $pages[ $slug ]['title'] . ' – LakeCare';
}
add_filter( 'pre_get_document_title', 'lakecare_snapshot_document_title', 20 );

function lakecare_snapshot_asset_origin() {
	$origin = defined( 'LAKECARE_SNAPSHOT_ASSET_ORIGIN' ) ? LAKECARE_SNAPSHOT_ASSET_ORIGIN : 'https://olive-koala-859332.hostingersite.com';
	return untrailingslashit( esc_url_raw( $origin ) );
}

function lakecare_snapshot_rewrite_urls( $content ) {
	$home = untrailingslashit( home_url( '/' ) );
	$assets = lakecare_snapshot_asset_origin();
	$theme_uri = get_template_directory_uri();
	$content = str_replace( '{{LAKECARE_THEME}}', $theme_uri, $content );
	// The theme bundles its brand fonts; avoid duplicate Google Fonts requests from snapshots.
	$content = preg_replace( '~<link\b[^>]*\bhref=["\x27]https://fonts\.(?:googleapis|gstatic)\.com/[^"\x27]*["\x27][^>]*>~i', '', $content );
	$content = preg_replace( '~<link\b[^>]*\bhref=["\x27]https://fonts\.(?:googleapis|gstatic)\.com["\x27][^>]*>~i', '', $content );
	// Keep the Elementskit glyph font available locally with the theme's bundled CSS.
	$content = str_replace(
		'{{LAKECARE_HOME}}/wp-content/plugins/elementskit-lite/modules/elementskit-icon-pack/assets/css/ekiticons.css?ver=4.1.0',
		$theme_uri . '/assets/css/vendor/elementskit/css/ekiticons.css',
		$content
	);
	// Serve captured media from the theme when a bundled copy exists. Plugin CSS and other
	// runtime assets remain on the source asset origin because companion plugins provide them.
	$content = preg_replace_callback(
		'~(?:\{\{LAKECARE_HOME\}\}|https?://olive-koala-859332\.hostingersite\.com)/wp-content/uploads/(elementor/css/[^?"\'<>\s,]+|\d{4}/\d{2}/[^?"\'<>\s,]+)~i',
		static function ( $match ) use ( $theme_uri ) {
			$relative = $match[1];
			$local = get_template_directory() . '/assets/images/uploads/' . $relative;
			return is_file( $local ) ? $theme_uri . '/assets/images/uploads/' . $relative : $match[0];
		},
		$content
	);
	$content = str_replace( '{{LAKECARE_HOME}}/wp-content/', $assets . '/wp-content/', $content );
	return str_replace( '{{LAKECARE_HOME}}', $home, $content );
}

/** Resolve captured local page links through WordPress, including subdirectory/plain-permalink installs. */
function lakecare_snapshot_localize_page_links( $html ) {
	$pages = lakecare_snapshot_pages();
	$pages['academy-courses'] = array();
	$urls = array();
	return preg_replace_callback( '~(<a\b[^>]*?\bhref=)(["\x27])([^"\x27]*)(\2)~i', static function ( $match ) use ( $pages, &$urls ) {
		if ( ! preg_match( '~^/([a-z0-9-]*)/?(?:\?([^#]*))?(?:\#(.*))?$~i', $match[3], $parts ) ) { return $match[0]; }
		$slug = $parts[1];
		if ( '' !== $slug && ! isset( $pages[ $slug ] ) ) { return $match[0]; }
		if ( ! isset( $urls[ $slug ] ) ) {
			$page = '' === $slug ? null : get_page_by_path( $slug, OBJECT, 'page' );
			$urls[ $slug ] = $page ? get_permalink( $page ) : home_url( '' === $slug ? '/' : '/' . $slug . '/' );
		}
		$url = $urls[ $slug ];
		if ( ! empty( $parts[2] ) ) { $url .= ( false === strpos( $url, '?' ) ? '?' : '&' ) . $parts[2]; }
		if ( isset( $parts[3] ) && '' !== $parts[3] ) { $url .= '#' . $parts[3]; }
		return $match[1] . $match[2] . esc_url( $url ) . $match[4];
	}, $html );
}

/** Use the bundled full-size image for responsive markup if only that captured variant is packaged. */
function lakecare_snapshot_localize_img_srcset( $html ) {
	return preg_replace_callback( '~<img\b[^>]*>~i', static function ( $match ) {
		$tag = $match[0];
		if ( preg_match( '~\bsrc=["\x27]([^"\x27]*?/assets/images/uploads/[^"\x27]+)["\x27]~i', $tag ) ) {
			$tag = preg_replace( '~\s+srcset=["\x27][^"\x27]*["\x27]~i', '', $tag );
		}
		return $tag;
	}, $html );
}

/** Remove snapshot style blocks after their CSS has been collected into per-page theme assets. */
function lakecare_snapshot_remove_style_blocks( $html ) {
	return preg_replace_callback( '~<style\b([^>]*)>.*?</style\s*>~is', static function ( $match ) {
		$attributes = $match[1];
		// Keep WordPress-owned global/custom/form tokens; they are not generated Elementor CSS
		// and removing them silently drops site-wide theme settings and custom styling.
		if ( preg_match( '~\bid=["\'](?:global-styles-inline-css|wp-custom-css|wpforms-css-vars-root)["\']~i', $attributes ) ) {
			return $match[0];
		}
		return '';
	}, $html );
}

function lakecare_snapshot_enqueue_inline_css() {
	$slug = lakecare_snapshot_slug();
	$fonts = get_template_directory() . '/assets/css/fonts/lakecare-fonts.css';
	if ( is_readable( $fonts ) ) { wp_enqueue_style( 'lakecare-local-fonts', get_template_directory_uri() . '/assets/css/fonts/lakecare-fonts.css', array(), md5_file( $fonts ) ); }
	$css = get_template_directory() . '/assets/css/snapshots/' . $slug . '.css';
	if ( isset( lakecare_snapshot_pages()[ $slug ] ) && is_readable( $css ) ) {
		wp_enqueue_style( 'lakecare-snapshot-inline-' . $slug, get_template_directory_uri() . '/assets/css/snapshots/' . $slug . '.css', array(), md5_file( $css ) );
	}
}
add_action( 'wp_enqueue_scripts', 'lakecare_snapshot_enqueue_inline_css', 5 );

/** Progressive scroll animation for snapshot pages; never hide content if JavaScript fails. */
function lakecare_enqueue_scroll_reveal() {
	if ( lakecare_uses_academy_dashboard() || ! isset( lakecare_snapshot_pages()[ lakecare_snapshot_slug() ] ) ) { return; }
	$dir = get_template_directory();
	$uri = get_template_directory_uri();
	$css = $dir . '/assets/css/scroll-reveal.css';
	$js = $dir . '/assets/js/scroll-reveal.js';
	if ( is_readable( $css ) ) { wp_enqueue_style( 'lakecare-scroll-reveal', $uri . '/assets/css/scroll-reveal.css', array(), md5_file( $css ) ); }
	if ( is_readable( $js ) ) { wp_enqueue_script( 'lakecare-scroll-reveal', $uri . '/assets/js/scroll-reveal.js', array(), md5_file( $js ), true ); }
}
add_action( 'wp_enqueue_scripts', 'lakecare_enqueue_scroll_reveal', 20 );

/** Let the companion LMS own its full-screen dashboard and styles. */
function lakecare_uses_academy_dashboard() {
	return function_exists( 'carefirst_is_dashboard_page' ) && carefirst_is_dashboard_page() && apply_filters( 'carefirst_lms_dashboard_fullscreen', true );
}

function lakecare_snapshot_head_assets() {
	if ( lakecare_uses_academy_dashboard() ) { return; }
	$slug = lakecare_snapshot_slug();
	$file = get_template_directory() . '/snapshots/' . $slug . '-head.html';
	if ( ! isset( lakecare_snapshot_pages()[ $slug ] ) || ! is_readable( $file ) ) { return; }
	$assets = file_get_contents( $file );
	if ( false !== $assets ) {
		$assets = lakecare_snapshot_remove_style_blocks( $assets );
		// Snapshot presentation is owned by the theme; do not depend on generated Elementor/Elementskit CSS files.
		// Keep the Elementskit icon font (elementor-icons-ekiticons-css): it is rewritten to the
		// bundled local copy below and renders the hero arrows and menu glyphs. Only Elementor's
		// own icon stylesheet is stripped.
		$assets = preg_replace( "~<link[^>]*id='(?:elementor-post-[0-9]+-css|elementor-frontend-css|elementor-icons-css|widget-[^']+-css|e-animation-[^']+-css|ekit-[^']+-css|swiper-css|e-swiper-css|elementor-gf-[^']+-css|carefirst-lms-fonts-css)'[^>]*>~i", '', $assets );
		$assets = preg_replace( '~<link[^>]*id="(?:elementor-post-[0-9]+-css|elementor-frontend-css|elementor-icons-css|widget-[^"]+-css|e-animation-[^"]+-css|ekit-[^"]+-css|swiper-css|e-swiper-css|elementor-gf-[^"]+-css|carefirst-lms-fonts-css)"[^>]*>~i', '', $assets );
		$assets = lakecare_snapshot_rewrite_urls( $assets );
		if ( 'home' === $slug ) {
			$hero_css = get_template_directory() . '/assets/css/snapshots/home-hero-assets.css';
			if ( is_readable( $hero_css ) ) {
				$hero_css_url = get_template_directory_uri() . '/assets/css/snapshots/home-hero-assets.css?ver=' . rawurlencode( (string) md5_file( $hero_css ) );
			$assets .= "\n<link rel='stylesheet' id='lakecare-home-hero-assets-css' href='" . esc_url( $hero_css_url ) . "' media='all' />\n";
		}
		}
		echo $assets; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted repository HTML; generated asset URL is escaped above.
	}
}
add_action( 'wp_head', 'lakecare_snapshot_head_assets', 99 );

/** Load the global brand layer after captured/plugin styles on every front-end template. */
function lakecare_snapshot_output_site_enhancements() {
	if ( lakecare_uses_academy_dashboard() ) { return; }
	$slug = lakecare_snapshot_slug();
	$chrome_file = get_template_directory() . '/assets/css/site-chrome.css';
	if ( lakecare_snapshot_has_shared_chrome( $slug ) && is_readable( $chrome_file ) ) {
		$chrome_url = get_template_directory_uri() . '/assets/css/site-chrome.css?ver=' . rawurlencode( (string) md5_file( $chrome_file ) );
		echo '<link rel="stylesheet" id="lakecare-site-chrome-css" href="' . esc_url( $chrome_url ) . '" media="all" />' . "\n";
	}
	$design_file = get_template_directory() . '/assets/css/design-system.css';
	if ( is_readable( $design_file ) ) {
		$design_url = get_template_directory_uri() . '/assets/css/design-system.css?ver=' . rawurlencode( (string) md5_file( $design_file ) );
		echo '<link rel="stylesheet" id="lakecare-design-system-css" href="' . esc_url( $design_url ) . '" media="all" />' . "\n";
	}
	$compat_file = get_template_directory() . '/assets/css/elementor-compat.css';
	if ( is_readable( $compat_file ) ) {
		$compat_url = get_template_directory_uri() . '/assets/css/elementor-compat.css?ver=' . rawurlencode( (string) md5_file( $compat_file ) );
		echo '<link rel="stylesheet" id="lakecare-elementor-compat-css" href="' . esc_url( $compat_url ) . '" media="all" />' . "\n";
	}
	$file = get_template_directory() . '/assets/css/site-enhancements.css';
	if ( ! is_readable( $file ) ) { return; }
	$url = get_template_directory_uri() . '/assets/css/site-enhancements.css?ver=' . rawurlencode( (string) md5_file( $file ) );
	echo '<link rel="stylesheet" id="lakecare-site-enhancements-css" href="' . esc_url( $url ) . '" media="all" />' . "\n";
	// Keep these two requested footer treatments explicit and last in the cascade, including over Elementor inline styles.
	echo '<style id="lakecare-footer-color-fixes">
	body .elementor-location-footer .elementor-element-19c21e7,
	body .elementor-location-footer .elementor-element-19c21e7 * { color: #000 !important; }
	body .elementor-location-footer .elementor-element-19c21e7 .elementor-element-5dd43543 .elementor-icon-list-text,
	body .elementor-location-footer .elementor-element-19c21e7 .elementor-element-5dd43543 .elementor-icon-list-item a {
		color: #174F55 !important; font-weight: 700 !important;
	}
	body .elementor-location-footer .elementor-element-19c21e7 .elementor-element-5dd43543 .elementor-icon-list-icon,
	body .elementor-location-footer .elementor-element-19c21e7 .elementor-element-5dd43543 .elementor-icon-list-icon svg { color: #147B80 !important; fill: currentColor !important; }
	body .elementor-location-footer .elementor-element-19c21e7 svg,
	body .elementor-location-footer .elementor-element-19c21e7 svg * { fill: currentColor !important; }
	body .elementor-location-footer .elementor-element-7c48447f a.elementor-button,
	body .elementor-location-footer .elementor-element-7c48447f a.elementor-button:hover,
	body .elementor-location-footer .elementor-element-7c48447f a.elementor-button:focus-visible {
		background: #fff !important; background-color: #fff !important; background-image: none !important;
		border-color: #fff !important; color: #153f45 !important;
	}
	body .elementor-location-footer .elementor-element-7c48447f a.elementor-button * { color: #153f45 !important; }
	</style>' . "\n";
	$responsive_file = get_template_directory() . '/assets/css/responsive-overrides.css';
	if ( is_readable( $responsive_file ) ) {
		$responsive_url = get_template_directory_uri() . '/assets/css/responsive-overrides.css?ver=' . rawurlencode( (string) md5_file( $responsive_file ) );
		echo '<link rel="stylesheet" id="lakecare-responsive-overrides-css" href="' . esc_url( $responsive_url ) . '" media="all" />' . "\n";
	}
	$consistency_file = get_template_directory() . '/assets/css/consistency.css';
	if ( is_readable( $consistency_file ) ) {
		$consistency_url = get_template_directory_uri() . '/assets/css/consistency.css?ver=' . rawurlencode( (string) md5_file( $consistency_file ) );
		echo '<link rel="stylesheet" id="lakecare-consistency-css" href="' . esc_url( $consistency_url ) . '" media="all" />' . "\n";
	}
	$typography_file = get_template_directory() . '/assets/css/typography.css';
	if ( is_readable( $typography_file ) ) {
		$typography_url = get_template_directory_uri() . '/assets/css/typography.css?ver=' . rawurlencode( (string) md5_file( $typography_file ) );
		echo '<link rel="stylesheet" id="lakecare-typography-css" href="' . esc_url( $typography_url ) . '" media="all" />' . "\n";
	}
}
add_action( 'wp_head', 'lakecare_snapshot_output_site_enhancements', 100 );

/** Snapshot markup uses theme-owned behavior; do not enqueue stale captured Elementor/Elementskit scripts. */

/** Provide a theme-owned, keyboard-accessible mobile menu without relying on Elementskit JS. */
function lakecare_enqueue_primary_menu_controller() {
	if ( lakecare_uses_academy_dashboard() || ! lakecare_snapshot_has_shared_chrome( lakecare_snapshot_slug() ) ) { return; }
	$file = get_template_directory() . '/assets/js/primary-menu.js';
	if ( ! is_readable( $file ) ) { return; }
	wp_enqueue_script(
		'lakecare-primary-menu',
		get_template_directory_uri() . '/assets/js/primary-menu.js',
		array(),
		(string) filemtime( $file ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'lakecare_enqueue_primary_menu_controller', 100 );

/** Rotate the Home hero one card at a time, independent of Swiper initialization. */
function lakecare_enqueue_home_hero_controller() {
	if ( 'home' !== lakecare_snapshot_slug() ) { return; }
	$file = get_template_directory() . '/assets/js/home-hero-single.js';
	if ( ! is_readable( $file ) ) { return; }
	wp_enqueue_script(
		'lakecare-home-hero-single',
		get_template_directory_uri() . '/assets/js/home-hero-single.js',
		array(),
		(string) filemtime( $file ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'lakecare_enqueue_home_hero_controller', 100 );

/** Keep dynamically rendered booking service names consistent with page copy. */
function lakecare_enqueue_booking_display_names() {
	if ( 'booking-now' !== lakecare_snapshot_slug() ) { return; }
	$file = get_template_directory() . '/assets/js/booking-display-names.js';
	if ( is_readable( $file ) ) {
		wp_enqueue_script( 'lakecare-booking-display-names', get_template_directory_uri() . '/assets/js/booking-display-names.js', array(), (string) filemtime( $file ), true );
	}
}
add_action( 'wp_enqueue_scripts', 'lakecare_enqueue_booking_display_names', 110 );

/** Replace a matching root DIV, including nested DIVs, with fresh shortcode output. */
function lakecare_snapshot_replace_div( $html, $class, $replacement ) {
	$tags = array();
	if ( ! preg_match_all( '/<\/?div\b[^>]*>/i', $html, $tags, PREG_OFFSET_CAPTURE ) ) { return $html; }
	$depth = 0;
	$start = null;
	foreach ( $tags[0] as $tag ) {
		$token = $tag[0];
		$offset = $tag[1];
		$has_class = preg_match( '/class=["\']([^"\']*)["\']/i', $token, $class_match ) && in_array( $class, preg_split( '/\s+/', trim( $class_match[1] ) ), true );
		if ( null === $start && ! preg_match( '/^<\/div/i', $token ) && $has_class ) {
			$start = $offset;
			$depth = 1;
			continue;
		}
		if ( null === $start ) { continue; }
		if ( preg_match( '/^<\/div/i', $token ) ) { --$depth; } elseif ( ! preg_match( '/\/>$/', $token ) ) { ++$depth; }
		if ( 0 === $depth ) {
			return substr( $html, 0, $start ) . $replacement . substr( $html, $offset + strlen( $token ) );
		}
	}
	return $html;
}

/** Ensure the captured header's skip link always lands on a real, focusable content target. */
function lakecare_snapshot_ensure_content_target( $html ) {
	$html = preg_replace_callback( '~<[a-z][a-z0-9]*\\b(?=[^>]*\\bid=["\\x27]content["\\x27])[^>]*>~i', static function ( $match ) {
		if ( preg_match( '~\\btabindex=["\\x27]~i', $match[0] ) ) { return $match[0]; }
		return substr( $match[0], 0, -1 ) . ' tabindex="-1">';
	}, $html, 1, $target_count );
	if ( $target_count ) { return $html; }
	$html = preg_replace_callback( '~<div\\b(?=[^>]*data-elementor-type=["\\x27]wp-page["\\x27])[^>]*>~i', static function ( $match ) {
		return preg_replace( '~<div\\b~i', '<div id="content" tabindex="-1"', $match[0], 1 );
	}, $html, 1 );
	if ( ! preg_match( '~\\bid=["\\x27]content["\\x27]~i', $html ) ) {
		$html = preg_replace( '~(?=<div\\b(?=[^>]*id=["\\x27]cfd-app["\\x27]))~i', '<span id="content" tabindex="-1"></span>', $html, 1 );
	}
	if ( ! preg_match( '~\\bid=["\\x27]content["\\x27]~i', $html ) ) {
		$html = '<span id="content" tabindex="-1"></span>' . $html;
	}
	return $html;
}

function lakecare_password_reset_page_url( $redirect_to = '' ) {
	$page = get_page_by_path( 'student-password-reset', OBJECT, 'page' );
	$url = $page ? get_permalink( $page ) : home_url( '/student-password-reset/' );
	if ( $redirect_to ) { $url = add_query_arg( 'redirect_to', $redirect_to, $url ); }
	return $url;
}

/** Do not cache pages containing the reset nonce or status message. */
function lakecare_password_reset_nocache() {
	if ( 'student-password-reset' !== lakecare_snapshot_slug() ) { return; }
	if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
	nocache_headers();
}
add_action( 'template_redirect', 'lakecare_password_reset_nocache', 1 );

/** Build the anonymous password-reset form while keeping personal data out of URLs. */
function lakecare_password_reset_form_markup() {
	$redirect_to = home_url( '/student-dashboard/' );
	if ( isset( $_GET['redirect_to'] ) ) {
		$candidate = wp_unslash( $_GET['redirect_to'] );
		if ( function_exists( 'wp_validate_redirect' ) ) { $redirect_to = wp_validate_redirect( $candidate, $redirect_to ); }
	}
	$sent = isset( $_GET['sent'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['sent'] ) );
	$expired = isset( $_GET['reset_error'] ) && 'expired' === sanitize_key( wp_unslash( $_GET['reset_error'] ) );
	$nonce = wp_nonce_field( 'lakecare_password_reset', 'lakecare_reset_nonce', false, false );
	$status = $expired ? '<p class="lc-reset-status lc-reset-status-error" role="alert">Your session expired. Please enter your details and try again.</p>' : ( $sent ? '<p class="lc-reset-status" role="status">If an account matches that username or email address, we’ll send password-reset instructions shortly. Please check your inbox and spam folder.</p>' : '' );
	return $status . '<form class="lc-reset-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . $nonce
		. '<input type="hidden" name="action" value="lakecare_password_reset_request">'
		. '<input type="hidden" name="redirect_to" value="' . esc_attr( $redirect_to ) . '">'
		. '<div class="lc-reset-trap" aria-hidden="true"><label>Leave this field empty<input type="text" name="company_website" tabindex="-1" autocomplete="off"></label></div>'
		. '<label class="lc-reset-label" for="lc-reset-identifier">Username or email address</label>'
		. '<input class="lc-reset-input" id="lc-reset-identifier" name="user_login" type="text" autocomplete="username" autocapitalize="none" spellcheck="false" aria-describedby="lc-reset-intro" required maxlength="190">'
		. '<button class="lc-reset-submit" type="submit">Email me a reset link</button></form>';
}

/** Process requests with WordPress's one-time reset keys and generic responses to prevent account enumeration. */
function lakecare_password_reset_request() {
	$redirect_to = home_url( '/student-dashboard/' );
	if ( isset( $_POST['redirect_to'] ) ) {
		$candidate = wp_unslash( $_POST['redirect_to'] );
		if ( function_exists( 'wp_validate_redirect' ) ) { $redirect_to = wp_validate_redirect( $candidate, $redirect_to ); }
	}
	$return_url = add_query_arg( array( 'sent' => '1', 'redirect_to' => $redirect_to ), lakecare_password_reset_page_url() );
	$valid_nonce = isset( $_POST['lakecare_reset_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lakecare_reset_nonce'] ) ), 'lakecare_password_reset' );
	if ( ! $valid_nonce ) {
		wp_safe_redirect( add_query_arg( array( 'reset_error' => 'expired', 'redirect_to' => $redirect_to ), lakecare_password_reset_page_url() ) );
		exit;
	}
	if ( $valid_nonce && empty( $_POST['company_website'] ) ) {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$rate_key = 'lc_reset_rate_' . substr( wp_hash( $ip ), 0, 24 );
		$count = (int) get_transient( $rate_key );
		if ( $count < 5 ) {
			set_transient( $rate_key, $count + 1, 10 * MINUTE_IN_SECONDS );
			$identifier = isset( $_POST['user_login'] ) ? substr( sanitize_text_field( wp_unslash( $_POST['user_login'] ) ), 0, 190 ) : '';
			$user = is_email( $identifier ) ? get_user_by( 'email', $identifier ) : get_user_by( 'login', $identifier );
			if ( $user && ! is_wp_error( $user ) && is_email( $user->user_email ) ) {
				$key = get_password_reset_key( $user );
				if ( ! is_wp_error( $key ) ) {
					$reset_url = network_site_url( 'wp-login.php', 'login' );
					$reset_url = add_query_arg( array( 'action' => 'rp', 'key' => $key, 'login' => $user->user_login, 'redirect_to' => $redirect_to ), $reset_url );
					$subject = sprintf( __( '[%s] Password Reset', 'default' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
					$message = sprintf( __( "A password reset was requested for this account: %s\n\nTo choose a new password, use this one-time link:\n\n%s\n\nIf you did not request this, you can safely ignore this email.", 'default' ), $user->user_login, $reset_url );
					if ( ! wp_mail( $user->user_email, $subject, $message ) ) { error_log( '[LakeCare] Password reset email could not be sent.' ); }
				}
			}
		}
	}
	wp_safe_redirect( $return_url );
	exit;
}
add_action( 'admin_post_nopriv_lakecare_password_reset_request', 'lakecare_password_reset_request' );
add_action( 'admin_post_lakecare_password_reset_request', 'lakecare_password_reset_request' );

function lakecare_snapshot_has_shared_chrome( $slug ) {
	$file = get_template_directory() . '/snapshots/' . $slug . '.html';
	if ( ! is_readable( $file ) ) { return false; }
	$html = file_get_contents( $file );
	return false !== $html && false !== strpos( $html, 'ekit-template-content-header' ) && false !== strpos( $html, 'data-elementor-type="footer"' );
}

function lakecare_snapshot_content( $slug ) {
	$file = get_template_directory() . '/snapshots/' . $slug . '.html';
	if ( ! is_readable( $file ) ) { return ''; }
	$html = file_get_contents( $file );
	if ( false === $html ) { return ''; }
	$html = lakecare_snapshot_remove_style_blocks( $html );
	$html = lakecare_snapshot_replace_div( $html, 'ekit-template-content-header', '' );
	$html = preg_replace( '~<a\b(?=[^>]*class=["\'][^"\']*\bskip-link\b)[^>]*>.*?</a\s*>~is', '', $html, 1 );
	$html = preg_replace( '~<footer\b(?=[^>]*data-elementor-type=["\']footer["\'])[^>]*>.*?</footer\s*>~is', '', $html, 1 );
	$html = lakecare_snapshot_rewrite_urls( $html );
	$html = lakecare_snapshot_localize_page_links( $html );
	if ( 'student-password-reset' === $slug ) {
		$html = str_replace( '<!-- LAKECARE_PASSWORD_RESET_FORM -->', lakecare_password_reset_form_markup(), $html );
	}
	$html = lakecare_snapshot_localize_img_srcset( $html );
	// Keep the About page readable if Elementor's entrance-animation scripts fail to initialize.
	if ( 'about-us' === $slug ) { $html = preg_replace( '/\\belementor-invisible\\b/', '', $html ); }
	if ( 'booking-now' === $slug ) {
		$booking_enabled = lakecare_forms_is_enabled( 'booking-now' );
		$booking = $booking_enabled && shortcode_exists( 'session_booking' ) ? trim( do_shortcode( '[session_booking]' ) ) : '';
		$has_booking_root = $booking && preg_match( '~<div\b(?=[^>]*class="[^"]*\bssb-app\b)[^>]*>~i', $booking );
		if ( $has_booking_root ) {
			$booking = preg_replace_callback( '~<div\b(?=[^>]*class="[^"]*\bssb-app\b)[^>]*>~i', static function ( $match ) {
				$root = $match[0];
				$anchor = '';
				if ( ! preg_match( '~\bid="([^"]*)"~i', $root, $id_match ) ) {
					$root = preg_replace( '~<div\b~i', '<div id="lakecare-booking-form" tabindex="-1"', $root, 1 );
				} elseif ( 'lakecare-booking-form' !== $id_match[1] ) {
					// Preserve a plugin-owned root ID while giving snapshot booking buttons a stable target.
					$anchor = '<span id="lakecare-booking-form" class="lakecare-booking-anchor" tabindex="-1"></span>';
				} elseif ( ! preg_match( '~\btabindex="~i', $root ) ) {
					$root = substr( $root, 0, -1 ) . ' tabindex="-1">';
				}
				return $anchor . $root . '<div class="lakecare-booking-loading" role="status">Loading the booking calendar… If it does not appear, <a href="mailto:info@lakecare.com">contact our team</a>.</div><noscript><p>Enable JavaScript to use the online booking calendar. For help, contact <a href="mailto:info@lakecare.com">our team</a>.</p></noscript>';
			}, $booking, 1 );
		} else {
			$booking = ! $booking_enabled
				? '<div id="lakecare-booking-form" class="lakecare-booking-unavailable" tabindex="-1" role="status"><strong>Online booking is temporarily paused.</strong><p>Please email <a href="mailto:info@lakecare.com">info@lakecare.com</a> and our team will help schedule your session.</p></div>'
			: '<div id="lakecare-booking-form" class="lakecare-booking-unavailable" tabindex="-1" role="status"><strong>Online booking is temporarily unavailable.</strong><p>Please email <a href="mailto:info@lakecare.com">info@lakecare.com</a> and our team will help schedule your session.</p></div>';
		}
		$html = preg_replace_callback( '~<div\b[^>]*class="[^"]*\bssb-app\b[^"]*"[^>]*></div>~i', static function () use ( $booking ) { return $booking; }, $html, 1 );
		$html = str_replace( 'href="#"', 'href="#lakecare-booking-form"', $html );
	}
	if ( 'student-dashboard' === $slug ) {
		$dashboard = '';
		if ( lakecare_forms_is_enabled( 'student-dashboard' ) && shortcode_exists( 'carefirst_dashboard' ) ) {
			$dashboard = trim( do_shortcode( '[carefirst_dashboard]' ) );
		}
		if ( '' === $dashboard || '[carefirst_dashboard]' === $dashboard ) {
			$dashboard = '<div class="lakecare-form-disabled" role="status">The student dashboard is temporarily unavailable. Please contact LakeCare for help.</div>';
		}
		$html = preg_replace_callback( '~<div\b(?=[^>]*id="cfd-app")[^>]*>\s*</div>~i', static function () use ( $dashboard ) { return $dashboard; }, $html, 1 );
	}
	if ( 'carefirst-academy' === $slug ) {
		$html = str_replace( 'href="/academy-courses/"', 'href="' . esc_url( lakecare_academy_catalog_url() ) . '"', $html );
	}
	// The plugin adds its own live enrollment root via wp_footer.
	if ( function_exists( 'carefirst_lms_cap' ) ) { $html = preg_replace( '/<div\b[^>]*id=["\']cfl-root["\'][^>]*>\s*<\/div>/i', '', $html, 1 ); }
	$html = lakecare_forms_integrate_snapshot_markup( $html, $slug );
	if ( 'student-login' === $slug ) {
		if ( get_option( 'users_can_register' ) && ! is_user_logged_in() ) {
			$register = '<p class="lc-student-register">New student? <a href="' . esc_url( wp_registration_url() ) . '">Create an account</a>.</p>';
			$html = str_replace( '</form>', '</form>' . $register, $html );
		}
		$dashboard_page = get_page_by_path( 'student-dashboard', OBJECT, 'page' );
		$dashboard_url = function_exists( 'carefirst_lms_dashboard_url' ) ? carefirst_lms_dashboard_url() : ( $dashboard_page ? get_permalink( $dashboard_page ) : home_url( '/student-dashboard/' ) );
		$redirect_url = isset( $_GET['academy'] ) && 'courses' === sanitize_key( wp_unslash( $_GET['academy'] ) ) ? lakecare_academy_catalog_url() : $dashboard_url;
		$html = preg_replace_callback( '~(<input\s+type="hidden"\s+name="redirect_to"\s+value=")[^"]*(")~i', static function ( $match ) use ( $redirect_url ) {
			return $match[1] . esc_url( $redirect_url ) . $match[2];
		}, $html, 1 );
		$login_url = esc_url( wp_login_url() );
		$reset_url = esc_url( lakecare_password_reset_page_url( $dashboard_url ) );
		$html = preg_replace_callback( '~<form\b[^>]*class="[^"]*elementor-login[^"]*"[^>]*>~i', static function ( $match ) use ( $login_url ) {
			$tag = preg_replace( '~\saction="[^"]*"~i', ' action="' . $login_url . '"', $match[0], 1 );
			return $tag;
		}, $html, 1 );
		$html = preg_replace_callback( '~<a\b[^>]*class="[^"]*elementor-lost-password[^"]*"[^>]*>~i', static function ( $match ) use ( $reset_url ) {
			return preg_replace( '~\bhref="[^"]*"~i', ' href="' . $reset_url . '"', $match[0], 1 );
		}, $html, 1 );
	}
	$html = lakecare_snapshot_ensure_content_target( $html );
	return $html;
}

function lakecare_snapshot_template( $template ) {
	if ( lakecare_uses_academy_dashboard() ) { return $template; }
	$slug = lakecare_snapshot_slug();
	if ( isset( lakecare_snapshot_pages()[ $slug ] ) && is_readable( get_template_directory() . '/snapshots/' . $slug . '.html' ) ) {
		return get_template_directory() . '/page-snapshot.php';
	}
	return $template;
}
add_filter( 'template_include', 'lakecare_snapshot_template', 99 );

/** Create missing WordPress page records so the imported snapshot routes work on a fresh site. */
function lakecare_snapshot_provision_pages() {
	try {
		$pages = lakecare_snapshot_pages();
		foreach ( $pages as $slug => $page ) {
			if ( 'home' === $slug ) { $existing = get_page_by_path( 'home', OBJECT, 'page' ); }
			else { $existing = get_page_by_path( $slug, OBJECT, 'page' ); }
			if ( $existing ) {
				$id = (int) $existing->ID;
			} else {
				$id = wp_insert_post( array(
					'post_type' => 'page',
					'post_status' => 'publish',
					'post_title' => $page['title'],
					'post_name' => $slug,
					'post_content' => '',
				), true );
				if ( is_wp_error( $id ) ) { continue; }
			}
			if ( 'home' === $slug && ! get_option( 'page_on_front' ) ) {
				update_option( 'show_on_front', 'page' );
				update_option( 'page_on_front', (int) $id );
			}
		}
		flush_rewrite_rules();
	} catch ( Throwable $error ) {
		error_log( '[LakeCare Fresh] Theme activation page setup failed: ' . $error->getMessage() );
	}
}
add_action( 'after_switch_theme', 'lakecare_snapshot_provision_pages' );

/** Add the new Team route on already-active installations without altering existing pages. */
function lakecare_provision_care_law_school_page_once() {
	if ( get_option( 'lakecare_care_law_school_page_provisioned' ) ) { return; }
	$existing = get_page_by_path( 'care-law-school', OBJECT, 'page' );
	if ( $existing ) {
		update_option( 'lakecare_care_law_school_page_provisioned', 1, false );
		return;
	}
	$id = wp_insert_post( array(
		'post_type' => 'page',
		'post_status' => 'publish',
		'post_title' => 'CARE Law School',
		'post_name' => 'care-law-school',
		'post_content' => '',
	), true );
	if ( ! is_wp_error( $id ) && $id ) { update_option( 'lakecare_care_law_school_page_provisioned', 1, false ); }
}
add_action( 'init', 'lakecare_provision_care_law_school_page_once' );

function lakecare_provision_team_page_once() {
	if ( get_option( 'lakecare_team_page_provisioned' ) ) { return; }
	$existing = get_page_by_path( 'our-team', OBJECT, 'page' );
	if ( $existing ) {
		update_option( 'lakecare_team_page_provisioned', 1, false );
		return;
	}
	$id = wp_insert_post( array(
		'post_type' => 'page',
		'post_status' => 'publish',
		'post_title' => 'Our Team',
		'post_name' => 'our-team',
		'post_content' => '',
	), true );
	if ( ! is_wp_error( $id ) && $id ) { update_option( 'lakecare_team_page_provisioned', 1, false ); }
}
add_action( 'init', 'lakecare_provision_team_page_once' );

/** Restore the Matters of the Heart route on sites where the theme is already active. */
function lakecare_provision_matters_of_the_heart_page_once() {
	if ( get_option( 'lakecare_matters_of_the_heart_page_provisioned' ) ) { return; }
	$existing = get_page_by_path( 'matters-of-the-heart', OBJECT, 'page' );
	if ( $existing ) {
		update_option( 'lakecare_matters_of_the_heart_page_provisioned', 1, false );
		return;
	}
	$id = wp_insert_post( array(
		'post_type' => 'page',
		'post_status' => 'publish',
		'post_title' => 'Matters of the Heart',
		'post_name' => 'matters-of-the-heart',
		'post_content' => '',
	), true );
	if ( ! is_wp_error( $id ) && $id ) { update_option( 'lakecare_matters_of_the_heart_page_provisioned', 1, false ); }
}
add_action( 'init', 'lakecare_provision_matters_of_the_heart_page_once' );

/** Provision the branded password-reset route on existing installations without replacing content. */
function lakecare_provision_password_reset_page_once() {
	if ( get_option( 'lakecare_password_reset_page_provisioned' ) ) { return; }
	$existing = get_page_by_path( 'student-password-reset', OBJECT, 'page' );
	if ( $existing ) {
		update_option( 'lakecare_password_reset_page_provisioned', 1, false );
		return;
	}
	$id = wp_insert_post( array(
		'post_type' => 'page',
		'post_status' => 'publish',
		'post_title' => 'Reset Your Password',
		'post_name' => 'student-password-reset',
		'post_content' => '',
	), true );
	if ( ! is_wp_error( $id ) && $id ) { update_option( 'lakecare_password_reset_page_provisioned', 1, false ); }
}
add_action( 'init', 'lakecare_provision_password_reset_page_once' );

function lakecare_snapshot_theme_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
}
add_action( 'after_setup_theme', 'lakecare_snapshot_theme_setup' );

/** Site forms managed by this theme. Companion-plugin and WordPress login forms remain owned by their providers. */
function lakecare_forms_catalog() {
	return array(
		'care-media' => array( 'label' => 'CARE Media inquiry', 'page' => 'CARE Media', 'owner' => 'theme', 'form_id' => 'cmInquiryForm' ),
		'partnership' => array( 'label' => 'Partnership inquiry', 'page' => 'Partnership', 'owner' => 'theme', 'form_id' => 'lcPartnerForm' ),
		'contact-us' => array( 'label' => 'Contact inquiry', 'page' => 'Contact Us', 'owner' => 'theme', 'form_id' => 'careCustomContactForm', 'theme_fallback' => true ),
		'booking-now' => array( 'label' => 'Session booking', 'page' => 'Booking Now', 'owner' => 'Session Booking plugin', 'form_id' => '' ),
		'carefirst-academy' => array( 'label' => 'Course/enrollment forms', 'page' => 'Carefirst Academy', 'owner' => 'CareFirst Academy plugin', 'form_id' => '' ),
		'student-dashboard' => array( 'label' => 'Student dashboard forms', 'page' => 'Student Dashboard', 'owner' => 'CareFirst Academy plugin', 'form_id' => '' ),
		'student-login' => array( 'label' => 'Student login', 'page' => 'Student Login', 'owner' => 'WordPress authentication', 'form_id' => '' ),
	);
}

/** Parse a comma-, semicolon-, or whitespace-separated notification list. */
function lakecare_forms_parse_recipients( $value ) {
	$value = is_string( $value ) ? $value : '';
	$parts = preg_split( '/[,;\s]+/', $value );
	$recipients = array();
	foreach ( $parts as $part ) {
		$email = sanitize_email( trim( $part ) );
		if ( $email && is_email( $email ) ) { $recipients[] = $email; }
	}
	return array_values( array_unique( $recipients ) );
}

function lakecare_forms_get_settings() {
	$settings = get_option( 'lakecare_forms_settings', array() );
	$settings = is_array( $settings ) ? $settings : array();
	$enabled = isset( $settings['enabled'] ) && is_array( $settings['enabled'] ) ? $settings['enabled'] : array();
	return array(
		'recipient' => implode( ', ', lakecare_forms_parse_recipients( isset( $settings['recipient'] ) ? $settings['recipient'] : sanitize_email( get_option( 'admin_email' ) ) ) ),
		'sender_name' => isset( $settings['sender_name'] ) ? sanitize_text_field( $settings['sender_name'] ) : get_bloginfo( 'name' ),
		'sender_email' => isset( $settings['sender_email'] ) ? sanitize_email( $settings['sender_email'] ) : sanitize_email( get_option( 'admin_email' ) ),
		'success_message' => isset( $settings['success_message'] ) ? sanitize_text_field( $settings['success_message'] ) : 'Thank you. Your inquiry has been received.',
		'confirmation_enabled' => isset( $settings['confirmation_enabled'] ) ? (int) (bool) $settings['confirmation_enabled'] : 1,
		'confirmation_subject' => isset( $settings['confirmation_subject'] ) ? sanitize_text_field( $settings['confirmation_subject'] ) : 'We received your message',
		'confirmation_message' => isset( $settings['confirmation_message'] ) ? sanitize_textarea_field( $settings['confirmation_message'] ) : 'Hello {name},\n\nThank you for contacting LakeCare. We received your message and will respond as soon as we can.',
		'smtp_enabled' => ! empty( $settings['smtp_enabled'] ),
		'smtp_host' => isset( $settings['smtp_host'] ) ? sanitize_text_field( $settings['smtp_host'] ) : '',
		'smtp_port' => isset( $settings['smtp_port'] ) ? absint( $settings['smtp_port'] ) : 587,
		'smtp_encryption' => isset( $settings['smtp_encryption'] ) && in_array( $settings['smtp_encryption'], array( 'tls', 'ssl', 'none' ), true ) ? $settings['smtp_encryption'] : 'tls',
		'smtp_auth' => ! empty( $settings['smtp_auth'] ),
		'smtp_username' => isset( $settings['smtp_username'] ) ? sanitize_text_field( $settings['smtp_username'] ) : '',
		'smtp_password' => isset( $settings['smtp_password'] ) ? (string) $settings['smtp_password'] : '',
		'enabled' => array_merge( array( 'care-media' => 1, 'partnership' => 1, 'contact-us' => 1, 'booking-now' => 1, 'carefirst-academy' => 1, 'student-dashboard' => 1 ), $enabled ),
	);
}

function lakecare_forms_is_enabled( $key ) {
	$settings = lakecare_forms_get_settings();
	return ! empty( $settings['enabled'][ $key ] );
}

/** Link administrators from the central forms screen to each workflow's native manager. */
function lakecare_forms_admin_destination( $key ) {
	if ( in_array( $key, array( 'care-media', 'partnership', 'contact-us' ), true ) ) {
		return array( admin_url( 'options-general.php?page=lakecare-forms-inbox' ), 'Open LakeCare inbox' );
	}
	if ( 'booking-now' === $key ) {
		return array( admin_url( 'admin.php?page=ssb-bookings' ), 'Manage bookings' );
	}
	if ( 'carefirst-academy' === $key || 'student-dashboard' === $key ) {
		$url = function_exists( 'post_type_exists' ) && post_type_exists( 'carefirst_course' )
			? admin_url( 'edit.php?post_type=carefirst_course' )
			: admin_url( 'admin.php?page=lakecare-academy' );
		return array( $url, 'Manage in CareFirst Academy' );
	}
	if ( 'student-login' === $key ) {
		return array( admin_url( 'users.php' ), 'Manage WordPress users' );
	}
	return array( admin_url( 'options-general.php?page=lakecare-forms' ), 'Open form settings' );
}

function lakecare_forms_register_entry_type() {
	register_post_type( 'lakecare_form_entry', array(
		'labels' => array( 'name' => 'Form submissions', 'singular_name' => 'Form submission' ),
		'public' => false,
		'show_ui' => false,
		'show_in_rest' => false,
		'exclude_from_search' => true,
		'capability_type' => 'post',
		'map_meta_cap' => true,
	) );
}
add_action( 'init', 'lakecare_forms_register_entry_type' );

require_once get_template_directory() . '/inc/academy-portal.php';
require_once get_template_directory() . '/inc/session-booking-setup.php';

// Keep the optional Academy integration separate from the form handlers.
require_once get_template_directory() . '/inc/carefirst-admin.php';

function lakecare_forms_register_admin_pages() {
	add_options_page( 'LakeCare Forms', 'LakeCare Forms', 'manage_options', 'lakecare-forms', 'lakecare_forms_settings_page' );
	add_submenu_page( 'options-general.php', 'LakeCare Form Inbox', 'LakeCare Form Inbox', 'manage_options', 'lakecare-forms-inbox', 'lakecare_forms_inbox_page' );
	add_menu_page( 'LakeCare Admin', 'LakeCare', 'manage_options', 'lakecare-admin', 'lakecare_admin_dashboard', 'dashicons-admin-home', 3 );
}
add_action( 'admin_menu', 'lakecare_forms_register_admin_pages', 20 );

/** A single administrator landing page linking to each workflow's native manager. */
function lakecare_admin_dashboard() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$forms_url = admin_url( 'options-general.php?page=lakecare-forms' );
	$inbox_url = admin_url( 'options-general.php?page=lakecare-forms-inbox' );
	$academy = lakecare_forms_admin_destination( 'carefirst-academy' );
	?>
	<div class="wrap lakecare-admin-dashboard">
		<h1>LakeCare Admin</h1>
		<p>Central shortcuts for the site’s forms, bookings, student access, and academy workflows. Each system keeps its submissions in its own secure WordPress manager.</p>
		<h2>Forms &amp; inquiries</h2>
		<div class="card"><h2>LakeCare Forms</h2><p>Set form availability, notification and confirmation email, and SMTP options.</p><p><a class="button button-primary" href="<?php echo esc_url( $forms_url ); ?>">Open form settings</a> <a class="button" href="<?php echo esc_url( $inbox_url ); ?>">Open inquiry inbox</a></p></div>
		<h2>Booking workflow</h2>
		<div class="card"><h2>Session Booking</h2><p>Manage appointments, session descriptions, availability, and booking notifications.</p><p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=ssb-bookings' ) ); ?>">View bookings</a> <a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=ssb_session' ) ); ?>">Manage sessions</a> <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=ssb-settings' ) ); ?>">Booking settings</a> <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=ssb-emails' ) ); ?>">Booking emails</a></p></div>
		<h2>Academy &amp; student access</h2>
		<div class="card"><h2>CareFirst Academy</h2><p>Courses, enrollments, students, and learning access stay managed by the installed Academy workflow.</p><p><a class="button button-primary" href="<?php echo esc_url( $academy[0] ); ?>"><?php echo esc_html( $academy[1] ); ?></a> <a class="button" href="<?php echo esc_url( admin_url( 'users.php' ) ); ?>">Manage WordPress users</a></p></div>
	</div>
	<?php
}

function lakecare_forms_register_setting() {
	register_setting( 'lakecare_forms_group', 'lakecare_forms_settings', array( 'sanitize_callback' => 'lakecare_forms_sanitize_settings' ) );
}
add_action( 'admin_init', 'lakecare_forms_register_setting' );

/** Configure the WordPress mailer using the site-owned SMTP settings, when enabled. */
function lakecare_forms_smtp_errors( $settings = null ) {
	$settings = is_array( $settings ) ? $settings : lakecare_forms_get_settings();
	$errors = array();
	if ( empty( $settings['smtp_enabled'] ) ) { return $errors; }
	if ( '' === trim( $settings['smtp_host'] ) ) { $errors[] = 'SMTP host is required.'; }
	if ( (int) $settings['smtp_port'] < 1 || (int) $settings['smtp_port'] > 65535 ) { $errors[] = 'SMTP port must be between 1 and 65535.'; }
	if ( ! in_array( $settings['smtp_encryption'], array( 'tls', 'ssl', 'none' ), true ) ) { $errors[] = 'Choose TLS, SSL, or no encryption.'; }
	if ( ! is_email( $settings['sender_email'] ) ) { $errors[] = 'A valid sender email address is required.'; }
	if ( ! empty( $settings['smtp_auth'] ) && ( '' === $settings['smtp_username'] || '' === $settings['smtp_password'] ) ) { $errors[] = 'SMTP authentication requires both a username and password.'; }
	return $errors;
}

/** Do not silently fall back to unauthenticated PHP mail when SMTP was explicitly enabled. */
function lakecare_forms_block_mail_if_smtp_invalid( $pre, $atts ) {
	$settings = lakecare_forms_get_settings();
	$errors = lakecare_forms_smtp_errors( $settings );
	if ( $errors ) {
		error_log( '[LakeCare Forms] SMTP is enabled but not configured: ' . implode( ' ', $errors ) );
		return false;
	}
	return $pre;
}
add_filter( 'pre_wp_mail', 'lakecare_forms_block_mail_if_smtp_invalid', 10, 2 );

/** Configure WordPress's PHPMailer instance for the site-owned SMTP transport. */
function lakecare_forms_configure_smtp( $mailer ) {
	$settings = lakecare_forms_get_settings();
	if ( empty( $settings['smtp_enabled'] ) || lakecare_forms_smtp_errors( $settings ) ) { return; }
	$mailer->isSMTP();
	$mailer->Host = $settings['smtp_host'];
	$mailer->Port = (int) $settings['smtp_port'];
	$mailer->SMTPAuth = ! empty( $settings['smtp_auth'] );
	$mailer->SMTPAutoTLS = 'tls' === $settings['smtp_encryption'];
	if ( $mailer->SMTPAuth ) {
		$mailer->Username = $settings['smtp_username'];
		$mailer->Password = $settings['smtp_password'];
	}
	$mailer->SMTPSecure = 'none' === $settings['smtp_encryption'] ? '' : $settings['smtp_encryption'];
}
add_action( 'phpmailer_init', 'lakecare_forms_configure_smtp' );

function lakecare_forms_log_mail_failure( $error ) {
	if ( is_wp_error( $error ) ) {
		error_log( '[LakeCare Forms] wp_mail transport error: ' . sanitize_text_field( $error->get_error_message() ) );
	}
}
add_action( 'wp_mail_failed', 'lakecare_forms_log_mail_failure' );

function lakecare_forms_mail_from( $email ) {
	$settings = lakecare_forms_get_settings();
	return $settings['sender_email'] ? $settings['sender_email'] : $email;
}
add_filter( 'wp_mail_from', 'lakecare_forms_mail_from' );
function lakecare_forms_mail_from_name( $name ) {
	$settings = lakecare_forms_get_settings();
	return $settings['sender_name'] ? $settings['sender_name'] : $name;
}
add_filter( 'wp_mail_from_name', 'lakecare_forms_mail_from_name' );

function lakecare_forms_sanitize_settings( $input ) {
	$input = is_array( $input ) ? $input : array();
	$catalog = lakecare_forms_catalog();
	$requested_enabled = isset( $input['enabled'] ) && is_array( $input['enabled'] ) ? $input['enabled'] : array();
	$enabled = array();
	foreach ( $catalog as $key => $form ) {
		if ( 'student-login' !== $key ) { $enabled[ $key ] = ! empty( $requested_enabled[ $key ] ) ? 1 : 0; }
	}
	$current = get_option( 'lakecare_forms_settings', array() );
	$current = is_array( $current ) ? $current : array();
	$recipient = isset( $input['recipient'] ) && is_string( $input['recipient'] ) ? implode( ', ', lakecare_forms_parse_recipients( $input['recipient'] ) ) : '';
	$sender_email = isset( $input['sender_email'] ) && is_string( $input['sender_email'] ) ? sanitize_email( $input['sender_email'] ) : '';
	$message = isset( $input['success_message'] ) && is_string( $input['success_message'] ) ? sanitize_text_field( $input['success_message'] ) : '';
	$confirmation = isset( $input['confirmation_message'] ) && is_string( $input['confirmation_message'] ) ? sanitize_textarea_field( $input['confirmation_message'] ) : '';
	$encryption = isset( $input['smtp_encryption'] ) && in_array( $input['smtp_encryption'], array( 'tls', 'ssl', 'none' ), true ) ? $input['smtp_encryption'] : 'tls';
	// SMTP passwords are credentials, not display text: preserve punctuation exactly.
	// A blank password field keeps the saved secret unless the explicit clear box is checked.
	$password = ! empty( $input['smtp_clear_password'] ) ? '' : ( isset( $input['smtp_password'] ) && is_string( $input['smtp_password'] ) && '' !== $input['smtp_password'] ? str_replace( "\0", '', $input['smtp_password'] ) : ( isset( $current['smtp_password'] ) ? (string) $current['smtp_password'] : '' ) );
	return array(
		'recipient' => $recipient ? $recipient : sanitize_email( get_option( 'admin_email' ) ),
		'sender_name' => isset( $input['sender_name'] ) ? sanitize_text_field( $input['sender_name'] ) : get_bloginfo( 'name' ),
		'sender_email' => $sender_email ? $sender_email : sanitize_email( get_option( 'admin_email' ) ),
		'success_message' => $message ? $message : 'Thank you. Your inquiry has been received.',
		'confirmation_enabled' => ! empty( $input['confirmation_enabled'] ) ? 1 : 0,
		'confirmation_subject' => isset( $input['confirmation_subject'] ) ? sanitize_text_field( $input['confirmation_subject'] ) : 'We received your message',
		'confirmation_message' => $confirmation ? $confirmation : 'Hello {name},\n\nThank you for contacting LakeCare. We received your message and will respond as soon as we can.',
		'smtp_enabled' => ! empty( $input['smtp_enabled'] ) ? 1 : 0,
		'smtp_host' => isset( $input['smtp_host'] ) ? sanitize_text_field( $input['smtp_host'] ) : '',
		'smtp_port' => isset( $input['smtp_port'] ) ? absint( $input['smtp_port'] ) : 587,
		'smtp_encryption' => $encryption,
		'smtp_auth' => ! empty( $input['smtp_auth'] ) ? 1 : 0,
		'smtp_username' => isset( $input['smtp_username'] ) ? sanitize_text_field( $input['smtp_username'] ) : '',
		'smtp_password' => $password,
		'enabled' => $enabled,
	);
}

function lakecare_forms_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$settings = lakecare_forms_get_settings();
	$catalog = lakecare_forms_catalog();
	?>
	<div class="wrap"><h1>LakeCare Forms</h1>
	<?php if ( isset( $_GET['lakecare_mail_test'] ) ) : $mail_test = sanitize_key( wp_unslash( $_GET['lakecare_mail_test'] ) ); ?>
		<div class="notice <?php echo 'sent' === $mail_test ? 'notice-success' : 'notice-error'; ?> is-dismissible"><p><?php
		if ( 'sent' === $mail_test ) { echo 'WordPress accepted the test email for sending. Check the destination inbox and spam folder; this does not guarantee inbox delivery.'; }
		elseif ( 'smtp_config' === $mail_test ) { echo 'SMTP is enabled but its configuration is incomplete or invalid. Check host, port, sender email, and authentication credentials.'; }
		elseif ( 'smtp_missing' === $mail_test ) { echo 'SMTP is enabled but the SMTP host is blank. Add the authorized mail host before testing.'; }
		else { echo 'The test email could not be sent. Check the SMTP host, port, encryption, credentials, recipient, and WordPress mail log.'; }
		?></p></div>
	<?php endif; ?>
	<p>Manage page availability, the LakeCare inbox, notification email, confirmation messages, and SMTP delivery here. Both administrator notifications and submitter receipts use the configured sender and mail transport. All configured inbox submissions are stored in WordPress even if an email is filtered as spam or cannot be delivered. Booking and course workflows remain local WordPress features until their internal submission hooks are available; no external service is called. Student login and reset credentials remain exclusively with WordPress authentication.</p>
	<?php if ( empty( $settings['smtp_enabled'] ) ) : ?><div class="notice notice-warning"><p><strong>Mail delivery is not authenticated:</strong> SMTP is currently disabled, so WordPress uses the web host’s default mail transport. Configure an authenticated SMTP mailbox below, set the sender address to an address authorized by that provider, and publish the provider’s SPF and DKIM DNS records plus a DMARC policy. This is required for reliable delivery; the theme cannot override recipient spam filtering.</p></div><?php endif; ?>
	<form method="post" action="options.php">
		<?php settings_fields( 'lakecare_forms_group' ); ?>
		<h2>Email and confirmations</h2><table class="form-table" role="presentation">
			<tr><th scope="row"><label for="lakecare-forms-recipient">Notification email</label></th><td><input id="lakecare-forms-recipient" class="regular-text" type="text" name="lakecare_forms_settings[recipient]" value="<?php echo esc_attr( $settings['recipient'] ); ?>" placeholder="team@example.com, admin@example.com" autocomplete="off" required><p class="description">Add one or more addresses separated by commas, semicolons, or spaces. New theme-owned inquiries are saved to the inbox and emailed to each valid address.</p></td></tr>
			<tr><th scope="row"><label for="lakecare-forms-sender-name">Sender name</label></th><td><input id="lakecare-forms-sender-name" class="regular-text" type="text" name="lakecare_forms_settings[sender_name]" value="<?php echo esc_attr( $settings['sender_name'] ); ?>"></td></tr>
			<tr><th scope="row"><label for="lakecare-forms-sender-email">Sender email</label></th><td><input id="lakecare-forms-sender-email" class="regular-text" type="email" name="lakecare_forms_settings[sender_email]" value="<?php echo esc_attr( $settings['sender_email'] ); ?>"></td></tr>
			<tr><th scope="row"><label for="lakecare-forms-success">Success message</label></th><td><input id="lakecare-forms-success" class="regular-text" type="text" name="lakecare_forms_settings[success_message]" value="<?php echo esc_attr( $settings['success_message'] ); ?>"></td></tr>
			<tr><th scope="row">Confirmation email</th><td><label><input type="checkbox" name="lakecare_forms_settings[confirmation_enabled]" value="1" <?php checked( $settings['confirmation_enabled'] ); ?>> Send submitters a receipt for supported inquiry forms</label><p><input class="regular-text" type="text" name="lakecare_forms_settings[confirmation_subject]" value="<?php echo esc_attr( $settings['confirmation_subject'] ); ?>" aria-label="Confirmation subject"></p><textarea class="large-text" rows="5" name="lakecare_forms_settings[confirmation_message]"><?php echo esc_textarea( $settings['confirmation_message'] ); ?></textarea><p class="description">Use {name} and {form} placeholders. Login and password-reset messages are never copied or sent through this inbox.</p></td></tr>
			</table><h2>SMTP delivery</h2><table class="form-table" role="presentation"><tr><th scope="row">SMTP delivery</th><td><label><input type="checkbox" name="lakecare_forms_settings[smtp_enabled]" value="1" <?php checked( $settings['smtp_enabled'] ); ?>> Send WordPress mail through configured SMTP</label>
				<p><input class="regular-text" type="text" name="lakecare_forms_settings[smtp_host]" value="<?php echo esc_attr( $settings['smtp_host'] ); ?>" placeholder="SMTP host" aria-label="SMTP host"> <input type="number" min="1" max="65535" name="lakecare_forms_settings[smtp_port]" value="<?php echo esc_attr( $settings['smtp_port'] ); ?>" aria-label="SMTP port" style="width:100px"></p>
				<p><select name="lakecare_forms_settings[smtp_encryption]" aria-label="SMTP encryption"><option value="tls" <?php selected( $settings['smtp_encryption'], 'tls' ); ?>>TLS</option><option value="ssl" <?php selected( $settings['smtp_encryption'], 'ssl' ); ?>>SSL</option><option value="none" <?php selected( $settings['smtp_encryption'], 'none' ); ?>>None</option></select> <label><input type="checkbox" name="lakecare_forms_settings[smtp_auth]" value="1" <?php checked( $settings['smtp_auth'] ); ?>> Authentication</label></p>
				<p><input class="regular-text" type="text" autocomplete="username" name="lakecare_forms_settings[smtp_username]" value="<?php echo esc_attr( $settings['smtp_username'] ); ?>" placeholder="SMTP username" aria-label="SMTP username"> <input class="regular-text" type="password" autocomplete="new-password" name="lakecare_forms_settings[smtp_password]" value="" placeholder="Leave blank to keep saved password" aria-label="SMTP password"></p>
				<p><label><input type="checkbox" name="lakecare_forms_settings[smtp_clear_password]" value="1"> Clear the saved SMTP password</label></p>
				<p class="description">Use the exact host, port, and security mode supplied by your mail provider (commonly TLS/587 or SSL/465). Use a sender address authorized by that provider. SMTP passwords are stored in WordPress options; use a restricted mail account and protect database backups. Saving a blank password keeps the existing one unless “Clear” is checked.</p><p class="description"><strong>Spam prevention:</strong> publish the SPF and DKIM records supplied by your mail host in your domain DNS, and add a DMARC policy. A successful test only confirms the server accepted the message; it cannot guarantee inbox placement.</p></td></tr>
		</table>
		<h2>Form availability by page</h2><p class="description">Use these controls to show or pause each public form workflow. Submission records remain in the workflow’s native manager, linked in the last column. Student sign in remains a protected WordPress authentication flow and is never copied into the LakeCare inbox.</p><table class="widefat striped"><thead><tr><th>Form</th><th>Page</th><th>Managed by</th><th>Availability and handling</th><th>Manage submissions</th></tr></thead><tbody>
		<?php foreach ( $catalog as $key => $form ) : $destination = lakecare_forms_admin_destination( $key ); ?><tr><td><?php echo esc_html( $form['label'] ); ?></td><td><?php echo esc_html( $form['page'] ); ?></td><td><?php echo esc_html( $form['owner'] ); ?></td><td><?php if ( 'student-login' === $key ) : ?>WordPress authentication only; never stored in the inbox.<?php else : ?><label><input type="checkbox" name="lakecare_forms_settings[enabled][<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( ! empty( $settings['enabled'][ $key ] ) ); ?>> Available</label><p class="description"><?php echo 'theme' === $form['owner'] ? 'Submission saved to the LakeCare inbox with notification and confirmation settings.' : ( ! empty( $form['theme_fallback'] ) ? 'Fallback submissions go to the LakeCare inbox; a complete local form keeps its native handler.' : 'Availability managed here; submission follows the installed local WordPress workflow.' ); ?></p><?php endif; ?></td><td><a href="<?php echo esc_url( $destination[0] ); ?>"><?php echo esc_html( $destination[1] ); ?></a></td></tr><?php endforeach; ?>
		</tbody></table>
		<?php submit_button( 'Save form settings' ); ?>
	</form><p><a class="button button-secondary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=lakecare_forms_test_mail' ), 'lakecare_forms_test_mail' ) ); ?>">Send test email</a> <a class="button button-secondary" href="<?php echo esc_url( admin_url( 'options-general.php?page=lakecare-forms-inbox' ) ); ?>">Open submission inbox</a></p></div>
	<?php
}

function lakecare_forms_inbox_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	if ( isset( $_GET['view'] ) ) {
		$entry = get_post( absint( $_GET['view'] ) );
		if ( $entry && 'lakecare_form_entry' === $entry->post_type ) {
			$data = get_post_meta( $entry->ID, '_lakecare_form_data', true );
			$data = is_array( $data ) ? $data : array();
			echo '<div class="wrap"><h1>' . esc_html( get_the_title( $entry ) ) . '</h1><p><a href="' . esc_url( admin_url( 'options-general.php?page=lakecare-forms-inbox' ) ) . '">← Back to inbox</a></p><table class="widefat striped"><tbody>';
			foreach ( $data as $label => $value ) { echo '<tr><th>' . esc_html( ucwords( str_replace( '_', ' ', $label ) ) ) . '</th><td>' . nl2br( esc_html( (string) $value ) ) . '</td></tr>'; }
			echo '</tbody></table></div>';
			return;
		}
	}
	$entries = get_posts( array( 'post_type' => 'lakecare_form_entry', 'post_status' => 'private', 'numberposts' => 100, 'orderby' => 'date', 'order' => 'DESC' ) );
	?>
	<div class="wrap"><h1>LakeCare Form Inbox</h1><p>CARE Media, Partnership, and the Contact Us fallback are stored here. Provider-native bookings and course actions remain with their plugins; student login/reset data is never copied here.</p><table class="widefat striped"><thead><tr><th>Received</th><th>Form</th><th>Submission</th><th></th></tr></thead><tbody>
	<?php if ( ! $entries ) : ?><tr><td colspan="4">No submissions yet.</td></tr><?php else : foreach ( $entries as $entry ) : $data = get_post_meta( $entry->ID, '_lakecare_form_data', true ); $data = is_array( $data ) ? $data : array(); $form = isset( $data['_form_label'] ) ? $data['_form_label'] : 'Inquiry'; $name = isset( $data['name'] ) ? $data['name'] : ( isset( $data['full_name'] ) ? $data['full_name'] : ( isset( $data['contact_name'] ) ? $data['contact_name'] : ( isset( $data['organization_name'] ) ? $data['organization_name'] : '' ) ) ); ?>
	<tr><td><?php echo esc_html( get_the_date( 'Y-m-d H:i', $entry ) ); ?></td><td><?php echo esc_html( $form ); ?></td><td><?php echo esc_html( $name ); ?></td><td><a href="<?php echo esc_url( admin_url( 'options-general.php?page=lakecare-forms-inbox&view=' . $entry->ID ) ); ?>">View</a> | <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=lakecare_delete_entry&entry=' . $entry->ID ), 'lakecare_delete_entry_' . $entry->ID ) ); ?>" onclick="return confirm('Delete this submission?');">Delete</a></td></tr>
	<?php endforeach; endif; ?></tbody></table></div>
	<?php
}

function lakecare_forms_delete_entry() {
	$entry_id = isset( $_GET['entry'] ) ? absint( $_GET['entry'] ) : 0;
	if ( ! current_user_can( 'manage_options' ) || ! $entry_id ) { wp_die( 'Access denied.' ); }
	check_admin_referer( 'lakecare_delete_entry_' . $entry_id );
	$entry = get_post( $entry_id );
	if ( $entry && 'lakecare_form_entry' === $entry->post_type ) { wp_delete_post( $entry_id, true ); }
	wp_safe_redirect( admin_url( 'options-general.php?page=lakecare-forms-inbox' ) );
	exit;
}
add_action( 'admin_post_lakecare_delete_entry', 'lakecare_forms_delete_entry' );

function lakecare_forms_send_test_email() {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Access denied.' ); }
	check_admin_referer( 'lakecare_forms_test_mail' );
	$settings = lakecare_forms_get_settings();
	if ( ! empty( $settings['smtp_enabled'] ) && '' === trim( $settings['smtp_host'] ) ) {
		$url = add_query_arg( 'lakecare_mail_test', 'smtp_missing', admin_url( 'options-general.php?page=lakecare-forms' ) );
		wp_safe_redirect( $url );
		exit;
	}
	if ( lakecare_forms_smtp_errors( $settings ) || ! lakecare_forms_parse_recipients( $settings['recipient'] ) ) {
		$url = add_query_arg( 'lakecare_mail_test', 'smtp_config', admin_url( 'options-general.php?page=lakecare-forms' ) );
		wp_safe_redirect( $url );
		exit;
	}
	$sent = wp_mail( $settings['recipient'], '[' . get_bloginfo( 'name' ) . '] LakeCare Forms test', 'This is a test message from the LakeCare Forms backend.' );
	$url = add_query_arg( 'lakecare_mail_test', $sent ? 'sent' : 'failed', admin_url( 'options-general.php?page=lakecare-forms' ) );
	wp_safe_redirect( $url );
	exit;
}
add_action( 'admin_post_lakecare_forms_test_mail', 'lakecare_forms_send_test_email' );

function lakecare_forms_ajax_submit() {
	if ( ! check_ajax_referer( 'lakecare_form_submit', 'nonce', false ) ) { wp_send_json_error( array( 'message' => 'The form security token expired. Refresh the page and try again.' ), 403 ); }
	$key = isset( $_POST['form_key'] ) ? sanitize_key( wp_unslash( $_POST['form_key'] ) ) : '';
	$catalog = lakecare_forms_catalog();
	if ( ! isset( $catalog[ $key ] ) || ( 'theme' !== $catalog[ $key ]['owner'] && empty( $catalog[ $key ]['theme_fallback'] ) ) || ! lakecare_forms_is_enabled( $key ) ) { wp_send_json_error( array( 'message' => 'This form is currently unavailable.' ), 403 ); }
	if ( ! empty( $_POST['website_hp'] ) ) { wp_send_json_success( array( 'message' => 'Thank you. Your inquiry has been received.' ) ); }
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$rate_key = 'lc_form_rate_' . substr( wp_hash( $ip . '|' . $key ), 0, 24 );
	if ( get_transient( $rate_key ) ) { wp_send_json_error( array( 'message' => 'Please wait a moment before sending another inquiry.' ), 429 ); }
	$allowed = 'care-media' === $key ? array( 'name', 'email', 'category', 'message' ) : ( 'contact-us' === $key ? array( 'full_name', 'organization_name', 'email_address', 'phone_number', 'inquiry_type', 'message' ) : array( 'organization_name', 'contact_name', 'contact_email', 'partnership_track', 'program_interest', 'participant_count', 'implementation_timeline', 'partnership_goals' ) );
	$data = array();
	foreach ( $allowed as $field ) {
		if ( ! isset( $_POST[ $field ] ) || is_array( $_POST[ $field ] ) ) { $data[ $field ] = ''; continue; }
		$value = wp_unslash( $_POST[ $field ] );
		$data[ $field ] = in_array( $field, array( 'message', 'partnership_goals' ), true ) ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
	}
	$email_key = 'care-media' === $key ? 'email' : ( 'contact-us' === $key ? 'email_address' : 'contact_email' );
	$required = 'care-media' === $key ? array( 'name', 'email', 'message' ) : ( 'contact-us' === $key ? array( 'full_name', 'email_address', 'inquiry_type', 'message' ) : array( 'organization_name', 'contact_name', 'contact_email', 'partnership_track', 'program_interest', 'participant_count', 'implementation_timeline', 'partnership_goals' ) );
	foreach ( $required as $field ) { if ( '' === trim( $data[ $field ] ) ) { wp_send_json_error( array( 'message' => 'Please complete all required fields.' ), 400 ); } }
	if ( ! is_email( $data[ $email_key ] ) ) { wp_send_json_error( array( 'message' => 'Please enter a valid email address.' ), 400 ); }
	if ( 'care-media' === $key && ! in_array( $data['category'], array( 'Media & Press Inquiries', 'Creative Collaborations', 'Production Partnerships', 'Story Submissions', 'General Inquiries' ), true ) ) { wp_send_json_error( array( 'message' => 'Please choose a valid inquiry category.' ), 400 ); }
	if ( 'partnership' === $key ) {
		$choices = array(
			'partnership_track' => array( 'Church & Ministry', 'Schools & Colleges', 'Nonprofits & Community Organizations', 'Correctional & Reentry', 'Community Programs', 'Corporate & Business', 'Existing Partner Access Request' ),
			'participant_count' => array( '1–25 participants', '26–75 participants', '76–150 participants', '151–300 participants', '300+ participants' ),
			'implementation_timeline' => array( 'Immediate (Within 30 days)', 'Near-term (1–3 months)', 'Mid-term (3–6 months)', 'Exploratory / Planning ahead (6+ months)' ),
		);
		foreach ( $choices as $field => $allowed_values ) {
			if ( ! in_array( $data[ $field ], $allowed_values, true ) ) { wp_send_json_error( array( 'message' => 'Please choose valid partnership options.' ), 400 ); }
		}
	}
	if ( 'contact-us' === $key && ! in_array( $data['inquiry_type'], array( 'Youth Program Enrollment', 'Program Partnership', 'Curriculum and Course Inquiry', 'Request a Workshop', 'Speaking Engagement', 'CareFirst Academy', 'CARE Next Program Inquiry', 'General Inquiry' ), true ) ) { wp_send_json_error( array( 'message' => 'Please choose a valid contact topic.' ), 400 ); }
	set_transient( $rate_key, 1, MINUTE_IN_SECONDS );
	$data['_form_label'] = $catalog[ $key ]['label'];
	$entry_id = wp_insert_post( array( 'post_type' => 'lakecare_form_entry', 'post_status' => 'private', 'post_title' => $catalog[ $key ]['label'] . ': ' . current_time( 'Y-m-d H:i:s' ), 'post_content' => '', 'meta_input' => array( '_lakecare_form_data' => $data ) ), true );
	if ( is_wp_error( $entry_id ) ) { wp_send_json_error( array( 'message' => 'We could not save your inquiry. Please try again later.' ), 500 ); }
	$settings = lakecare_forms_get_settings();
	$body = '';
	foreach ( $data as $label => $value ) { if ( 0 !== strpos( $label, '_' ) ) { $body .= ucwords( str_replace( '_', ' ', $label ) ) . ":\n" . $value . "\n\n"; } }
	$headers = array( 'Reply-To: ' . sanitize_email( $data[ $email_key ] ) );
	$notification_sent = wp_mail( $settings['recipient'], '[' . get_bloginfo( 'name' ) . '] ' . $catalog[ $key ]['label'], $body, $headers );
	if ( ! $notification_sent ) { error_log( '[LakeCare Forms] Notification email failed for entry ' . absint( $entry_id ) ); }
	if ( ! empty( $settings['confirmation_enabled'] ) ) {
		$submitter_name = isset( $data['name'] ) ? $data['name'] : ( isset( $data['full_name'] ) ? $data['full_name'] : ( isset( $data['contact_name'] ) ? $data['contact_name'] : '' ) );
		$confirmation = strtr( $settings['confirmation_message'], array( '{name}' => $submitter_name, '{form}' => $catalog[ $key ]['label'] ) );
		wp_mail( $data[ $email_key ], $settings['confirmation_subject'], $confirmation );
	}
	wp_send_json_success( array( 'message' => $settings['success_message'] ) );
}
add_action( 'wp_ajax_lakecare_form_submit', 'lakecare_forms_ajax_submit' );
add_action( 'wp_ajax_nopriv_lakecare_form_submit', 'lakecare_forms_ajax_submit' );

function lakecare_forms_enqueue_frontend() {
	$slug = lakecare_snapshot_slug();
	$key = 'care-media' === $slug ? 'care-media' : ( 'partnership' === $slug ? 'partnership' : ( 'contact-us' === $slug ? 'contact-us' : '' ) );
	if ( ! $key ) { return; }
	$file = get_template_directory() . '/assets/js/lakecare-form-submit.js';
	if ( ! is_readable( $file ) ) { return; }
	wp_enqueue_script( 'lakecare-form-submit', get_template_directory_uri() . '/assets/js/lakecare-form-submit.js', array(), (string) filemtime( $file ), true );
	wp_localize_script( 'lakecare-form-submit', 'LakeCareFormConfig', array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'lakecare_form_submit' ),
		'formKey' => $key,
		'successMessage' => lakecare_forms_get_settings()['success_message'],
	) );
}
add_action( 'wp_enqueue_scripts', 'lakecare_forms_enqueue_frontend', 110 );

function lakecare_forms_integrate_snapshot_markup( $html, $slug ) {
	$key = 'care-media' === $slug ? 'care-media' : ( 'partnership' === $slug ? 'partnership' : ( 'contact-us' === $slug ? 'contact-us' : '' ) );
	if ( ! $key ) { return $html; }
	$catalog = lakecare_forms_catalog();
	$form_id = $catalog[ $key ]['form_id'];
	$form_pattern = '~<form\b(?=[^>]*\bid="' . preg_quote( $form_id, '~' ) . '")[^>]*>.*?</form>~is';
	if ( ! lakecare_forms_is_enabled( $key ) ) {
		return preg_replace( $form_pattern, '<div class="lakecare-form-disabled" role="status">This form is temporarily unavailable.</div>', $html, 1 );
	}
	return preg_replace_callback( $form_pattern, static function ( $match ) use ( $key ) {
		$form = preg_replace( '/\s+onsubmit="[^"]*"/i', '', $match[0] );
		// Without JavaScript, never fall back to a GET request containing personal data.
		$form = preg_replace_callback( '/<form\b[^>]*>/i', static function ( $tag ) use ( $key ) {
			$opening = preg_replace( '/\s+method\s*=\s*(?:"[^"]*"|\x27[^\x27]*\x27|[^\s>]+)/i', '', $tag[0] );
			return preg_replace( '/<form\b/i', '<form method="post" data-lakecare-form="' . esc_attr( $key ) . '"', $opening, 1 );
		}, $form, 1 );
		$trap = '<div class="lakecare-hp" aria-hidden="true" style="position:absolute;left:-9999px"><label>Leave this field empty<input type="text" name="website_hp" tabindex="-1" autocomplete="off"></label></div>';
		return preg_replace( '~</form>~i', $trap . '<noscript><p>JavaScript is required to submit this form. Please contact LakeCare for assistance.</p></noscript></form>', $form, 1 );
	}, $html, 1 );
}
