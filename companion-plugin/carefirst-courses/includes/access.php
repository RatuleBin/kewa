<?php
/**
 * Student-side access rules: no toolbar, no WordPress admin area, and a sensible place to land after sign-in.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * A "student-only" account has no staff capabilities (students, subscribers, customers).
 * Editors, authors, shop managers and administrators are never treated as students.
 */
function carefirst_lms_is_student_only( $user = null ) {
	if ( null === $user ) {
		$user = wp_get_current_user();
	}
	if ( ! $user || ! $user->exists() ) {
		return false;
	}
	// Never classify the built-in Administrator role as student-only, even if
	// its capabilities were damaged before the theme's activation repair ran.
	if ( in_array( 'administrator', (array) $user->roles, true ) ) {
		return false;
	}
	// Treat plugin/site administrators as staff even when a custom role omits the
	// usual content-editing capabilities. They must not be redirected away from
	// wp-admin after activating the Academy plugin. This does not grant access;
	// WordPress still enforces each admin page's own capabilities.
	$staff_capabilities = array(
		'edit_posts',
		'edit_pages',
		'manage_options',
		'manage_woocommerce',
		'activate_plugins',
		'install_plugins',
		'update_plugins',
		'edit_plugins',
		'switch_themes',
		'edit_users',
	);
	foreach ( $staff_capabilities as $capability ) {
		if ( user_can( $user, $capability ) ) {
			return false;
		}
	}
	return true;
}

/* ----------------------------------------------------------- admin toolbar */
add_filter( 'show_admin_bar', function ( $show ) {
	if ( carefirst_lms_is_student_only() && apply_filters( 'carefirst_lms_hide_admin_bar', true ) ) {
		return false;
	}
	return $show;
} );

/* ------------------------------------------------------- block /wp-admin */
/**
 * Runs on "init" (not "admin_init"): WordPress shows its own "not allowed" error for some admin
 * pages before admin_init fires, and students should simply be sent to their dashboard.
 */
add_action( 'init', function () {
	global $pagenow;
	if ( ! is_admin() || wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
		return;
	}
	// These must stay reachable: form handlers (contact form, Stripe return page) and asset loaders.
	if ( in_array( $pagenow, array( 'admin-post.php', 'admin-ajax.php', 'load-styles.php', 'load-scripts.php' ), true ) ) {
		return;
	}
	if ( ! is_user_logged_in() || ! carefirst_lms_is_student_only() ) {
		return;
	}
	if ( ! apply_filters( 'carefirst_lms_block_admin', true ) ) {
		return;
	}
	wp_safe_redirect( carefirst_lms_dashboard_url() );
	exit;
}, 1 );

/* ------------------------------------------------- where students land */
/** After signing in, students go to their dashboard instead of wp-admin. */
add_filter( 'login_redirect', function ( $redirect_to, $requested, $user ) {
	if ( $user && ! is_wp_error( $user ) && carefirst_lms_is_student_only( $user ) && apply_filters( 'carefirst_lms_block_admin', true ) ) {
		if ( ! $requested || false !== strpos( $requested, 'wp-admin' ) ) {
			return carefirst_lms_dashboard_url();
		}
	}
	return $redirect_to;
}, 10, 3 );

/** After signing out, students return to the website home page. */
add_filter( 'logout_redirect', function ( $redirect_to, $requested, $user ) {
	if ( $user && ! is_wp_error( $user ) && carefirst_lms_is_student_only( $user ) && ! $requested ) {
		return add_query_arg( 'carefirst_notice', 'signedout', home_url( '/' ) );
	}
	return $redirect_to;
}, 10, 3 );

/* Brand the WordPress sign in, registration, and password recovery screens for Academy users. */
add_action( 'login_enqueue_scripts', function () {
	$logo = function_exists( 'get_theme_file_uri' ) ? get_theme_file_uri( '/assets/images/lakecare-logo.png' ) : '';
	if ( ! $logo ) {
		return;
	}
	?>
	<style>
		body.login { background: #f6f8f8; }
		.login #login h1 a { background-image: url("<?php echo esc_url( $logo ); ?>"); background-size: contain; background-position: center; width: 100%; height: 120px; }
		.login #loginform, .login #lostpasswordform, .login #registerform { border: 1px solid #dce6e6; border-radius: 12px; box-shadow: 0 12px 32px rgba(22, 57, 64, .08); }
		.login .button-primary { background: #2a8e9c; border-color: #2a8e9c; }
		.login .button-primary:hover, .login .button-primary:focus { background: #216f7a; border-color: #216f7a; }
		.login #nav a, .login #backtoblog a { color: #216f7a; }
	</style>
	<?php
} );
add_filter( 'login_headerurl', function () { return home_url( '/carefirst-academy/' ); } );
add_filter( 'login_headertext', function () { return __( 'CareFirst Academy', 'carefirst-courses' ); } );
