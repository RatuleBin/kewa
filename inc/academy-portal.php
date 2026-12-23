<?php
/** Academy catalog: public course discovery with authenticated student learning access. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function lakecare_academy_catalog_url() {
	$page = get_page_by_path( 'academy-courses', OBJECT, 'page' );
	return $page ? get_permalink( $page ) : home_url( '/academy-courses/' );
}

function lakecare_academy_login_url() {
	$page = get_page_by_path( 'student-login', OBJECT, 'page' );
	return $page ? get_permalink( $page ) : home_url( '/student-login/' );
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

/** Keep the catalog response out of shared caches; private student content stays behind LMS endpoints. */
function lakecare_academy_catalog_gate() {
	if ( ! lakecare_is_academy_catalog() ) { return; }
	if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
	nocache_headers();
}
add_action( 'template_redirect', 'lakecare_academy_catalog_gate', 1 );

/** Only an administrator-designated, published, zero-price course can receive public complimentary registration. */
function lakecare_academy_complimentary_registration_url() {
	return lakecare_academy_catalog_url() . '#complimentary-course-registration';
}
add_filter( 'carefirst_lms_complimentary_registration_url', 'lakecare_academy_complimentary_registration_url' );

function lakecare_academy_complimentary_course() {
	if ( function_exists( 'lakecare_forms_is_enabled' ) && ( ! lakecare_forms_is_enabled( 'carefirst-academy' ) || ! lakecare_forms_is_enabled( 'student-dashboard' ) ) ) { return null; }
	$id = (int) get_option( 'lakecare_complimentary_course_id', 0 );
	$post = $id ? get_post( $id ) : null;
	if ( ! $post || 'carefirst_course' !== $post->post_type || 'publish' !== $post->post_status ) { return null; }
	if ( 0 !== stripos( trim( $post->post_title ), 'The Matter at Hand' ) ) { return null; }
	if ( ! function_exists( 'carefirst_lms_course_price_minor' ) || carefirst_lms_course_price_minor( $id ) > 0 ) { return null; }
	if ( 'no' === get_post_meta( $id, '_carefirst_enrollment_open', true ) ) { return null; }
	return $post;
}

/** Admin-only selection: the public form can never choose an arbitrary course or unlock a paid course. */
function lakecare_academy_complimentary_course_box() {
	if ( ! function_exists( 'carefirst_lms_cap' ) || ! current_user_can( carefirst_lms_cap() ) ) { return; }
	add_meta_box( 'lakecare-complimentary-course', 'LakeCare complimentary introductory registration', function ( $post ) {
		wp_nonce_field( 'lakecare_complimentary_course', 'lakecare_complimentary_course_nonce' );
		$selected = (int) get_option( 'lakecare_complimentary_course_id', 0 );
		echo '<p><label><input type="checkbox" name="lakecare_complimentary_course_enabled" value="1" ' . checked( $selected, $post->ID, false ) . '> Enable public complimentary registration for this course</label></p>';
		echo '<p class="description">Only select the approved introductory course after its public description and course record are ready. The course must be published, open for enrollment, and have a zero price. Public signup grants access to this course only; all other courses require their own paid or administrator-authorized enrollment.</p>';
	}, 'carefirst_course', 'side', 'high' );
}
add_action( 'add_meta_boxes_carefirst_course', 'lakecare_academy_complimentary_course_box' );

function lakecare_academy_save_complimentary_course( $post_id, $post ) {
	if ( ! isset( $_POST['lakecare_complimentary_course_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lakecare_complimentary_course_nonce'] ) ), 'lakecare_complimentary_course' ) ) { return; }
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
	if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_post', $post_id ) ) { return; }
	$selected = (int) get_option( 'lakecare_complimentary_course_id', 0 );
	if ( ! empty( $_POST['lakecare_complimentary_course_enabled'] ) ) {
		$price = (float) get_post_meta( $post_id, '_carefirst_price', true );
		$open = get_post_meta( $post_id, '_carefirst_enrollment_open', true );
		if ( 'publish' === $post->post_status && 0 === stripos( trim( $post->post_title ), 'The Matter at Hand' ) && $price <= 0 && 'no' !== $open ) {
			update_option( 'lakecare_complimentary_course_id', (int) $post_id, false );
		} elseif ( $selected === (int) $post_id ) {
			delete_option( 'lakecare_complimentary_course_id' );
		}
	} elseif ( $selected === (int) $post_id ) {
		delete_option( 'lakecare_complimentary_course_id' );
	}
}
add_action( 'save_post_carefirst_course', 'lakecare_academy_save_complimentary_course', 20, 2 );

function lakecare_academy_complimentary_form() {
	$course = lakecare_academy_complimentary_course();
	$sent = isset( $_GET['registration'] ) && 'sent' === sanitize_key( wp_unslash( $_GET['registration'] ) );
	$failed = isset( $_GET['registration'] ) && 'error' === sanitize_key( wp_unslash( $_GET['registration'] ) );
	$out = '<section class="lc-free-course-registration" id="complimentary-course-registration" aria-labelledby="lc-free-course-title"><h2 id="lc-free-course-title">The Matter at Hand — Complimentary Introductory Course</h2>';
	if ( $sent ) {
		$out .= '<p class="lc-free-registration-status" role="status">If registration is available for the information provided, course access and login instructions have been sent to that email address. Please check your inbox and spam folder.</p>';
	} elseif ( $failed ) {
		$out .= '<p class="lc-free-registration-status" role="alert">We could not complete the registration or send instructions. Please try again later or contact LakeCare for assistance.</p>';
	}
	if ( ! $course ) {
		$out .= '<p>This complimentary course is currently in development. Registration will open when the approved course record and access settings are ready.</p></section>';
		return $out;
	}
	if ( ! function_exists( 'carefirst_lms_grant_manual_access' ) ) {
		$out .= '<p>Course registration is temporarily unavailable. Please contact LakeCare for assistance.</p></section>';
		return $out;
	}
	$out .= '<p>Register with your email address to receive course access instructions. Your account will be limited to this course unless additional access is authorized separately.</p>';
	$out .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="lc-free-registration-form">';
	$out .= wp_nonce_field( 'lakecare_complimentary_registration', 'lakecare_complimentary_registration_nonce', false, false );
	$out .= '<input type="hidden" name="action" value="lakecare_complimentary_registration">';
	$out .= '<div class="lc-registration-trap" aria-hidden="true"><label>Leave blank<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>';
	$out .= '<p><label for="lc-course-name">Full name</label><input id="lc-course-name" name="full_name" type="text" autocomplete="name" maxlength="100" required></p>';
	$out .= '<p><label for="lc-course-email">Email address</label><input id="lc-course-email" name="email" type="email" autocomplete="email" maxlength="190" required></p>';
	$out .= '<button type="submit">Register for the complimentary course</button></form></section>';
	return $out;
}

function lakecare_academy_complimentary_registration_redirect( $status ) {
	$url = add_query_arg( 'registration', $status, lakecare_academy_catalog_url() ) . '#complimentary-course-registration';
	wp_safe_redirect( $url );
	exit;
}

/** Guest enrollment is constrained to one approved zero-price course and requires email instructions. */
function lakecare_academy_handle_complimentary_registration() {
	if ( 'POST' !== strtoupper( isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' ) ) { lakecare_academy_complimentary_registration_redirect( 'error' ); }
	$nonce = isset( $_POST['lakecare_complimentary_registration_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['lakecare_complimentary_registration_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'lakecare_complimentary_registration' ) ) { lakecare_academy_complimentary_registration_redirect( 'error' ); }
	if ( ! empty( $_POST['website'] ) ) { lakecare_academy_complimentary_registration_redirect( 'sent' ); }
	$course = lakecare_academy_complimentary_course();
	if ( ! $course || ! function_exists( 'carefirst_lms_grant_manual_access' ) ) { lakecare_academy_complimentary_registration_redirect( 'error' ); }
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$ip_key = 'lc_course_ip_' . substr( wp_hash( $ip ), 0, 24 );
	$ip_count = (int) get_transient( $ip_key );
	if ( $ip_count >= 5 ) { lakecare_academy_complimentary_registration_redirect( 'error' ); }
	set_transient( $ip_key, $ip_count + 1, 10 * MINUTE_IN_SECONDS );
	$name = isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) : '';
	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	if ( '' === trim( $name ) || strlen( $name ) > 100 || ! is_email( $email ) ) { lakecare_academy_complimentary_registration_redirect( 'error' ); }
	$email_key = 'lc_course_email_' . substr( wp_hash( strtolower( $email ) ), 0, 24 );
	if ( get_transient( $email_key ) ) { lakecare_academy_complimentary_registration_redirect( 'sent' ); }

	$user = get_user_by( 'email', $email );
	$created = false;
	if ( ! $user ) {
		$parts = preg_split( '/\s+/', trim( $name ), 2 );
		$base = sanitize_user( current( explode( '@', $email ) ), true );
		$base = $base ? $base : 'learner';
		$login = $base;
		$suffix = 1;
		while ( username_exists( $login ) ) { $login = $base . $suffix++; }
		$roles = wp_roles();
		$role = $roles && isset( $roles->roles['carefirst_student'] ) ? 'carefirst_student' : 'subscriber';
		$user_id = wp_insert_user( array(
			'user_login' => $login, 'user_email' => $email, 'user_pass' => wp_generate_password( 32, true, true ),
			'first_name' => isset( $parts[0] ) ? $parts[0] : '', 'last_name' => isset( $parts[1] ) ? $parts[1] : '',
			'display_name' => $name, 'role' => $role,
		) );
		if ( is_wp_error( $user_id ) ) { $user = get_user_by( 'email', $email ); if ( ! $user ) { lakecare_academy_complimentary_registration_redirect( 'error' ); } }
		else { $user = get_user_by( 'id', $user_id ); $created = true; update_user_meta( $user_id, 'lakecare_intro_password_setup_pending', 1 ); }
	}
	if ( ! $user || ! $user->exists() ) { lakecare_academy_complimentary_registration_redirect( 'error' ); }
	if ( user_can( $user, 'manage_options' ) || user_can( $user, 'edit_posts' ) || user_can( $user, 'manage_woocommerce' ) ) { lakecare_academy_complimentary_registration_redirect( 'error' ); }

	$already_enrolled = carefirst_lms_user_has_access( $user->ID, $course->ID );
	$enrollment_id = $already_enrolled ? 1 : carefirst_lms_grant_manual_access( $user->ID, $course->ID, false );
	if ( ! $enrollment_id || ! carefirst_lms_user_has_access( $user->ID, $course->ID ) ) { lakecare_academy_complimentary_registration_redirect( 'error' ); }
	$dashboard_url = function_exists( 'carefirst_lms_dashboard_url' ) ? carefirst_lms_dashboard_url( $course->post_name ) : home_url( '/student-dashboard/' );
	$login_url = wp_login_url( $dashboard_url );
	$pending_setup = (bool) get_user_meta( $user->ID, 'lakecare_intro_password_setup_pending', true );
	if ( $created || $pending_setup ) {
		$reset_key = get_password_reset_key( $user );
		if ( is_wp_error( $reset_key ) ) {
			if ( ! $already_enrolled ) { carefirst_lms_update_enrollment( $enrollment_id, array( 'status' => 'revoked' ) ); }
			lakecare_academy_complimentary_registration_redirect( 'error' );
		}
		$reset_url = network_site_url( 'wp-login.php', 'login' );
		$reset_url = add_query_arg( array( 'action' => 'rp', 'key' => $reset_key, 'login' => $user->user_login, 'redirect_to' => $dashboard_url ), $reset_url );
		$message = "Hello " . $name . ",\n\nYour registration for The Matter at Hand complimentary introductory course is confirmed. Set your password with this one-time link:\n\n" . $reset_url . "\n\nThen sign in here to open your private student dashboard:\n" . $login_url . "\n\nYou have access to this course only. Additional courses require separate authorization.\n\nLakeCare";
	} else {
		$message = "Hello " . $name . ",\n\nYour registration for The Matter at Hand complimentary introductory course is confirmed. Sign in to your private student dashboard here:\n" . $login_url . "\n\nYou have access to this course only. Additional courses require separate authorization. If you need help resetting your password, use the password reset link on the Student Login page.\n\nLakeCare";
	}
	if ( ! wp_mail( $email, 'Your complimentary course registration — LakeCare', $message ) ) {
		if ( ! $already_enrolled ) { carefirst_lms_update_enrollment( $enrollment_id, array( 'status' => 'revoked' ) ); }
		lakecare_academy_complimentary_registration_redirect( 'error' );
	}
	if ( $created || $pending_setup ) { delete_user_meta( $user->ID, 'lakecare_intro_password_setup_pending' ); }
	set_transient( $email_key, 1, 10 * MINUTE_IN_SECONDS );
	lakecare_academy_complimentary_registration_redirect( 'sent' );
}
add_action( 'admin_post_nopriv_lakecare_complimentary_registration', 'lakecare_academy_handle_complimentary_registration' );
add_action( 'admin_post_lakecare_complimentary_registration', 'lakecare_academy_handle_complimentary_registration' );

/** Respect the existing dashboard availability switch even when the LMS owns its template. */
function lakecare_academy_dashboard_gate() {
	if ( function_exists( 'carefirst_is_dashboard_page' ) && carefirst_is_dashboard_page() && ! lakecare_forms_is_enabled( 'student-dashboard' ) ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
		nocache_headers();
		wp_die( esc_html__( 'The student dashboard is temporarily unavailable. Please contact LakeCare for help.' ), '', array( 'response' => 503 ) );
	}
}
add_action( 'template_redirect', 'lakecare_academy_dashboard_gate', 1 );

function lakecare_academy_catalog_template( $template ) {
	return lakecare_is_academy_catalog() ? get_template_directory() . '/templates/academy-catalog.php' : $template;
}
add_filter( 'template_include', 'lakecare_academy_catalog_template', 100 );

/** Keep LMS public catalog shortcodes available while respecting the Academy availability switch. */
function lakecare_academy_guard_store_shortcodes( $return, $tag ) {
	if ( false !== $return || ! in_array( $tag, array( 'carefirst_courses', 'carefirst_enroll' ), true ) ) { return $return; }
	if ( ! lakecare_forms_is_enabled( 'carefirst-academy' ) ) { return '<p>Course enrollment is temporarily unavailable.</p>'; }
	return $return;
}
add_filter( 'pre_do_shortcode_tag', 'lakecare_academy_guard_store_shortcodes', 10, 2 );

/** Allow the LMS's guest enrollment flow; disabled enrollment is blocked, Stripe webhooks remain public. */
function lakecare_academy_guard_checkout( $result, $server, $request ) {
	if ( null === $result && '/carefirst/v1/checkout' === untrailingslashit( $request->get_route() ) ) {
		if ( ! lakecare_forms_is_enabled( 'carefirst-academy' ) ) { return new WP_Error( 'lakecare_enrollment_disabled', 'Course enrollment is temporarily unavailable.', array( 'status' => 503 ) ); }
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

/** Correct the LMS dashboard's Browse courses links without changing Website or logo links. */
function lakecare_academy_fix_dashboard_links() {
	if ( ! function_exists( 'carefirst_is_dashboard_page' ) || ! carefirst_is_dashboard_page() || ! wp_script_is( 'carefirst-dash', 'enqueued' ) ) { return; }
	$file = get_template_directory() . '/assets/js/academy-dashboard-links.js';
	if ( ! is_readable( $file ) ) { return; }
	wp_enqueue_script( 'lakecare-dashboard-links', get_template_directory_uri() . '/assets/js/academy-dashboard-links.js', array( 'carefirst-dash' ), (string) filemtime( $file ), true );
	wp_localize_script( 'lakecare-dashboard-links', 'LakeCareDashboardLinks', array( 'catalogUrl' => lakecare_academy_catalog_url() ) );
}
add_action( 'wp_enqueue_scripts', 'lakecare_academy_fix_dashboard_links', 1000 );
