<?php
/** Academy catalog: WordPress-authenticated access to the LMS storefront. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function lakecare_academy_catalog_url() {
	$page = get_page_by_path( 'academy-courses', OBJECT, 'page' );
	return $page ? get_permalink( $page ) : home_url( '/academy-courses/' );
}

function lakecare_academy_login_url() {
	return add_query_arg( 'academy', 'courses', home_url( '/student-login/' ) );
}

/** Add the route without changing an existing page's content. */
function lakecare_academy_catalog_provision() {
	if ( get_option( 'lakecare_academy_catalog_page_ready' ) ) { return; }
	$page = get_page_by_path( 'academy-courses', OBJECT, 'page' );
	$id = $page ? $page->ID : wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Academy Courses', 'post_name' => 'academy-courses', 'post_content' => '' ), true );
	if ( $id && ! is_wp_error( $id ) ) { update_option( 'lakecare_academy_catalog_page_ready', 1, false ); }
}
add_action( 'init', 'lakecare_academy_catalog_provision', 20 );

function lakecare_is_academy_catalog() {
	return is_page( 'academy-courses' );
}

/** Redirect before output and prevent shared caches from serving student content. */
function lakecare_academy_catalog_gate() {
	if ( ! lakecare_is_academy_catalog() ) { return; }
	if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
	nocache_headers();
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( lakecare_academy_login_url() );
		exit;
	}
}
add_action( 'template_redirect', 'lakecare_academy_catalog_gate', 1 );

function lakecare_academy_catalog_template( $template ) {
	return lakecare_is_academy_catalog() ? get_template_directory() . '/templates/academy-catalog.php' : $template;
}
add_filter( 'template_include', 'lakecare_academy_catalog_template', 100 );

/** Prevent guest use of LMS storefront shortcodes outside the protected catalog. */
function lakecare_academy_guard_store_shortcodes( $return, $tag ) {
	if ( false !== $return || is_user_logged_in() || ! in_array( $tag, array( 'carefirst_courses', 'carefirst_enroll' ), true ) ) { return $return; }
	return '<p>Please <a href="' . esc_url( lakecare_academy_login_url() ) . '">sign in to explore courses</a>.</p>';
}
add_filter( 'pre_do_shortcode_tag', 'lakecare_academy_guard_store_shortcodes', 10, 2 );

/** Checkout is a student-only operation; Stripe webhooks remain publicly reachable. */
function lakecare_academy_guard_checkout( $result, $server, $request ) {
	if ( null === $result && '/carefirst/v1/checkout' === untrailingslashit( $request->get_route() ) && ! is_user_logged_in() ) {
		return new WP_Error( 'lakecare_login_required', 'Sign in before enrolling in a course.', array( 'status' => 401 ) );
	}
	return $result;
}
add_filter( 'rest_pre_dispatch', 'lakecare_academy_guard_checkout', 10, 3 );

/** Give enrolled learners a direct path from the full-screen dashboard to the catalog. */
function lakecare_academy_dashboard_catalog_link() {
	if ( ! function_exists( 'carefirst_is_dashboard_page' ) || ! carefirst_is_dashboard_page() || ! is_user_logged_in() ) { return; }
	echo '<style>.lc-dashboard-catalog-link{position:fixed;z-index:999;right:18px;bottom:18px;margin:0}.lc-dashboard-catalog-link a{display:inline-block;background:#0b535c;color:#fff;padding:12px 18px;border-radius:999px;font:600 16px/1.25 Inter,Arial,sans-serif;box-shadow:0 5px 20px rgba(0,0,0,.18)}.lc-dashboard-catalog-link a:focus-visible{outline:3px solid #137a87;outline-offset:3px}</style><p class="lc-dashboard-catalog-link"><a href="' . esc_url( lakecare_academy_catalog_url() ) . '">Explore courses</a></p>';
}
add_action( 'wp_footer', 'lakecare_academy_dashboard_catalog_link', 20 );
