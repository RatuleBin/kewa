<?php
/** Run with PHP CLI: php tests/theme_unit.php. WordPress APIs are stubbed for isolated theme tests. */
define( 'ABSPATH', __DIR__ . '/' );
define( 'OBJECT', 'OBJECT' );
set_error_handler( function ( $severity, $message, $file, $line ) { throw new ErrorException( $message, 0, $severity, $file, $line ); } );
function add_action() {}
function add_filter() {}
function apply_filters( $name, $value ) { return $value; }
function carefirst_is_dashboard_page() { return ! empty( $GLOBALS['test_dashboard'] ); }
function get_template_directory() { return dirname( __DIR__ ); }
function get_template_directory_uri() { return 'https://example.test/subsite/wp-content/themes/lakecare'; }
function has_site_icon() { return ! empty( $GLOBALS['test_site_icon'] ); }
function esc_url_raw( $value ) { return $value; }
function wp_login_url( $redirect = '' ) { return home_url( '/wp-login.php' ); }
function wp_lostpassword_url( $redirect = '' ) { return home_url( '/wp-login.php?action=lostpassword' ); }
function wp_unslash( $value ) { return $value; }
function wp_validate_redirect( $location, $default ) { return 0 === strpos( $location, 'https://example.test/' ) ? $location : $default; }
function sanitize_key( $value ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', $value ) ); }
function get_option( $name, $default = false ) { return isset( $GLOBALS['test_options'][ $name ] ) ? $GLOBALS['test_options'][ $name ] : $default; }
function get_bloginfo( $key ) { return 'LakeCare'; }
function sanitize_email( $email ) { return $email; }
function check_ajax_referer() { return true; }
function sanitize_text_field( $value ) { return trim( strip_tags( $value ) ); }
function sanitize_textarea_field( $value ) { return trim( strip_tags( $value ) ); }
function wp_hash( $value ) { return hash( 'sha256', $value ); }
function get_transient( $key ) { return false; }
function is_email( $value ) { return filter_var( $value, FILTER_VALIDATE_EMAIL ); }
class TestJson extends Exception { public $status; function __construct( $message, $status ) { parent::__construct( $message ); $this->status = $status; } }
function wp_send_json_error( $data, $status = 0 ) { throw new TestJson( $data['message'], $status ); }

function is_user_logged_in() { return ! empty( $GLOBALS['test_logged_in'] ); }
function shortcode_exists( $tag ) { return false; }
function untrailingslashit( $value ) { return rtrim( $value, '/' ); }
function home_url( $path = '/' ) { return 'https://example.test/subsite' . $path; }
function get_page_by_path( $slug ) { return (object) array( 'post_name' => $slug ); }
function get_permalink( $page ) { return 'student-password-reset' === $page->post_name ? home_url( '/student-password-reset/' ) : ( 'student-login' === $page->post_name ? home_url( '/student-login/' ) : 'https://example.test/subsite/?page_id=' . ( 'contact-us' === $page->post_name ? '42' : '99' ) ); }
function add_query_arg( $key, $value, $url ) { return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . $key . '=' . $value; }
function esc_url( $value ) { return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ); }
function admin_url( $path = '' ) { return 'https://example.test/wp-admin/' . ltrim( $path, '/' ); }
function wp_nonce_field( $action, $name = '_wpnonce', $referer = true, $display = true ) { return '<input type="hidden" name="' . esc_attr( $name ) . '" value="test-nonce">'; }
class WP_Error { public $code; public $data; function __construct( $code, $message, $data ) { $this->code = $code; $this->data = $data; } }
class TestRequest { private $route; function __construct( $route ) { $this->route = $route; } function get_route() { return $this->route; } }
function esc_attr( $value ) { return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ); }
require dirname( __DIR__ ) . '/functions.php';

function expect( $condition, $message ) {
	if ( ! $condition ) { fwrite( STDERR, "FAIL: {$message}\n" ); exit( 1 ); }
}
ob_start(); lakecare_academy_dashboard_brand(); $dashboard_brand = ob_get_clean();
expect( '' === $dashboard_brand, 'dashboard styles are not injected on ordinary pages' );
$GLOBALS['test_dashboard'] = true;
ob_start(); lakecare_academy_dashboard_brand(); $dashboard_brand = ob_get_clean();
expect( strpos( $dashboard_brand, 'academy-dashboard-brand.css' ) !== false && strpos( $dashboard_brand, 'lakecare-fonts.css' ) !== false, 'fullscreen dashboard loads scoped branding and local fonts' );
unset( $GLOBALS['test_dashboard'] );
$icons = lakecare_site_icon_tags();
expect( count( $icons ) === 3 && strpos( implode( '', $icons ), 'lakecare-icon-32.png' ) !== false, 'logo icon tags are generated' );
ob_start(); lakecare_fallback_site_icon(); $icon_output = ob_get_clean();
expect( strpos( $icon_output, 'apple-touch-icon' ) !== false, 'fallback icons appear without a WordPress Site Icon' );
$GLOBALS['test_site_icon'] = true;
ob_start(); lakecare_fallback_site_icon(); $icon_output = ob_get_clean();
expect( '' === $icon_output, 'fallback does not duplicate configured WordPress Site Icon tags' );
unset( $GLOBALS['test_site_icon'] );
$font_links = lakecare_snapshot_rewrite_urls( '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter"><link rel="stylesheet" href="https://example.test/other.css">' );
expect( strpos( $font_links, 'fonts.googleapis.com' ) === false && strpos( $font_links, 'fonts.gstatic.com' ) === false && strpos( $font_links, 'other.css' ) !== false, 'snapshot Google Fonts links are replaced without affecting other stylesheets' );
$links = lakecare_snapshot_localize_page_links( '<a href="/contact-us/?inquiry_type=CareFirst%20Academy#contact-form">Contact</a> <a href="/wp-admin/">Admin</a> <a href="#local">Skip</a>' );
expect( strpos( $links, 'https://example.test/subsite/?page_id=42&amp;inquiry_type=CareFirst%20Academy#contact-form' ) !== false, 'local links respect subdirectories, plain permalinks and query strings' );
expect( strpos( $links, 'href="/wp-admin/"' ) !== false && strpos( $links, 'href="#local"' ) !== false, 'non-page links are left intact' );
$source = '<div class="outer"><div class="target"><div>Inner</div></div><p>After</p></div>';
expect( lakecare_snapshot_replace_div( $source, 'target', '<section>New</section>' ) === '<div class="outer"><section>New</section><p>After</p></div>', 'nested div replacement' );
expect( lakecare_snapshot_replace_div( $source, 'missing', 'x' ) === $source, 'missing replacement leaves markup intact' );
$target = lakecare_snapshot_ensure_content_target( '<main id="content"><h1>Title</h1></main>' );
expect( strpos( $target, 'id="content" tabindex="-1"' ) !== false, 'existing skip target gains tabindex' );
$target = lakecare_snapshot_ensure_content_target( '<div data-elementor-type="wp-page">Body</div>' );
expect( strpos( $target, 'id="content" tabindex="-1"' ) !== false, 'Elementor skip target created' );
foreach ( array( 'contact-us' => 'careCustomContactForm', 'care-media' => 'cmInquiryForm', 'partnership' => 'lcPartnerForm' ) as $slug => $id ) {
	$source = '<form id="' . $id . '" method="get" onsubmit="old(event)"><input name="message"></form>';
	$out = lakecare_forms_integrate_snapshot_markup( $source, $slug );
	expect( strpos( $out, 'method="post"' ) !== false && strpos( $out, 'method="get"' ) === false, "{$slug} uses POST" );
	expect( strpos( $out, 'data-lakecare-form="' . $slug . '"' ) !== false, "{$slug} connects to submit handler" );
	expect( strpos( $out, 'onsubmit=' ) === false && strpos( $out, 'website_hp' ) !== false, "{$slug} removes stale handler and adds honeypot" );
}
foreach ( array_keys( lakecare_snapshot_pages() ) as $slug ) {
	$html = lakecare_snapshot_content( $slug );
	expect( '' !== $html, "{$slug} renders a snapshot" );
	expect( strpos( $html, 'id="content"' ) !== false, "{$slug} has a skip-link target" );
	if ( 'student-dashboard' !== $slug ) {
		expect( 1 === preg_match_all( '~<h1\b~i', $html ), "{$slug} has one H1" );
		expect( 1 === preg_match_all( '~<footer\b~i', $html ), "{$slug} has one footer" );
	}
}
$academy = lakecare_snapshot_content( 'carefirst-academy' );
expect( strpos( $academy, 'self-paced' ) !== false, 'hyphenated Academy copy remains intact' );
expect( strpos( $academy, '$39.00' ) === false && strpos( $academy, 'No reviews yet' ) === false, 'public Academy is not a storefront' );
$_POST = array( 'form_key' => 'partnership', 'organization_name' => 'Org', 'contact_name' => 'Name', 'contact_email' => 'user@example.test', 'program_interest' => 'Learning', 'partnership_goals' => 'Goals' );
try { lakecare_forms_ajax_submit(); expect( false, 'incomplete partnership rejected' ); }
catch ( TestJson $error ) { expect( 400 === $error->status && 'Please complete all required fields.' === $error->getMessage(), 'partnership required fields are checked server-side' ); }
$_POST += array( 'partnership_track' => 'Forged choice', 'participant_count' => '1–25 participants', 'implementation_timeline' => 'Immediate (Within 30 days)' );
try { lakecare_forms_ajax_submit(); expect( false, 'forged partnership option rejected' ); }
catch ( TestJson $error ) { expect( 400 === $error->status && 'Please choose valid partnership options.' === $error->getMessage(), 'partnership choices are checked server-side' ); }
$_POST = array();
$_GET['academy'] = 'courses';
$login = lakecare_snapshot_content( 'student-login' );
expect( strpos( $login, 'name="redirect_to" value="https://example.test/subsite/?page_id=99"' ) !== false, 'login redirects to the catalog permalink' );
expect( strpos( $login, 'action="https://example.test/subsite/wp-login.php"' ) !== false, 'login form posts to local WordPress' );
expect( strpos( $login, 'Lost your password?' ) !== false, 'password recovery remains available' );
expect( strpos( $login, '/student-password-reset/' ) !== false, 'password recovery links to the branded reset page' );
$_GET['redirect_to'] = 'https://example.test/subsite/student-dashboard/';
$_GET['sent'] = '1';
$reset = lakecare_snapshot_content( 'student-password-reset' );
expect( strpos( $reset, 'name="user_login"' ) !== false && strpos( $reset, 'lakecare_password_reset_request' ) !== false, 'reset page renders a working POST form' );
expect( strpos( $reset, 'name="redirect_to" value="https://example.test/subsite/student-dashboard/"' ) !== false, 'reset form keeps an allowed dashboard redirect' );
$_GET['redirect_to'] = 'https://other.test/path';
$untrusted_redirect = lakecare_snapshot_content( 'student-password-reset' );
expect( strpos( $untrusted_redirect, 'name="redirect_to" value="https://example.test/subsite/student-dashboard/"' ) !== false, 'reset form rejects external redirects' );
expect( strpos( $reset, 'If an account matches' ) !== false, 'reset responses do not disclose whether an account exists' );
expect( strpos( $reset, 'aria-describedby="lc-reset-intro"' ) !== false && strpos( $reset, 'id="lc-reset-intro"' ) !== false, 'reset instructions are connected to the input' );
$_GET['reset_error'] = 'expired';
$expired_reset = lakecare_snapshot_content( 'student-password-reset' );
expect( strpos( $expired_reset, 'Your session expired' ) !== false && strpos( $expired_reset, 'role="alert"' ) !== false && strpos( $expired_reset, 'If an account matches' ) === false, 'expired reset nonce shows a retry message instead of a false success' );
unset( $_GET['reset_error'] );
$recipients = lakecare_forms_parse_recipients( 'one@example.test, two@example.test; one@example.test invalid-address' );
expect( 2 === count( $recipients ) && 'one@example.test' === $recipients[0] && 'two@example.test' === $recipients[1], 'notification recipients accept separators, validate, and deduplicate addresses' );
unset( $_GET['academy'], $_GET['sent'], $_GET['redirect_to'] );
$request = new TestRequest( '/carefirst/v1/checkout' );
$error = lakecare_academy_guard_checkout( null, null, $request );
expect( $error instanceof WP_Error && $error->data['status'] === 401, 'guests cannot start Academy checkout' );
expect( lakecare_academy_guard_checkout( null, null, new TestRequest( '/carefirst/v1/stripe-webhook' ) ) === null, 'Stripe webhook remains accessible' );
expect( strpos( lakecare_academy_guard_store_shortcodes( false, 'carefirst_courses' ), 'academy=courses' ) !== false, 'guest course shortcode directs to sign in' );
$GLOBALS['test_logged_in'] = true;
expect( lakecare_academy_guard_checkout( null, null, $request ) === null, 'signed in student may start checkout' );
expect( lakecare_academy_guard_store_shortcodes( false, 'carefirst_courses' ) === false, 'signed in course shortcode is not intercepted' );
$GLOBALS['test_options']['lakecare_forms_settings'] = array( 'enabled' => array( 'carefirst-academy' => 0 ) );
$error = lakecare_academy_guard_checkout( null, null, $request );
expect( $error instanceof WP_Error && 503 === $error->data['status'], 'disabled Academy rejects checkout even for signed in users' );
expect( strpos( lakecare_academy_guard_store_shortcodes( false, 'carefirst_courses' ), 'temporarily unavailable' ) !== false, 'disabled Academy hides the storefront' );

echo "Theme helper tests passed.\n";
