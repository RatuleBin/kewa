#!/usr/bin/env python3
"""Regression checks for Academy public/private boundary and bundled course data."""
from pathlib import Path
from zipfile import ZipFile

ROOT = Path(__file__).resolve().parents[1]
plugin_path = ROOT / 'bundled-plugins' / 'carefirst-courses.zip'
with ZipFile(plugin_path) as plugin:
    names = set(plugin.namelist())
    assert 'carefirst-courses/data/courses.json' not in names, 'Do not ship curriculum seed data in the public plugin archive'
    rest = plugin.read('carefirst-courses/includes/rest.php').decode()
    assert "'fileUrl'       => ''" in rest, 'Student API must not leak direct, unauthenticated file URLs'
    frontend = plugin.read('carefirst-courses/includes/frontend.php').decode()
    card = frontend[frontend.index('function carefirst_lms_render_card'):frontend.index('/** [carefirst_courses]')]
    assert 'cfl-features' not in card and "['lessons']" not in card, 'Public course cards must not expose curriculum breakdowns'
    assert "esc_html( $c['price'] )" not in card and "'Coming soon'" in card, 'Course prices stay hidden until approved and closed courses are identified'
    assert "'Enroll now · %s'" not in frontend, 'Default public enrollment labels must not expose unconfirmed pricing'
    helpers = plugin.read('carefirst-courses/includes/helpers.php').decode()
    assert "carefirst_lms_option( 'payment_mode', 'stripe' )" in helpers, 'Live enrollment must default to payment-verified mode'
    assert "'permission_callback' => function () { return is_user_logged_in(); }" in rest, 'Student data and progress endpoints must require a signed-in account'
    assert "carefirst_lms_user_course_ids( $user->ID )" in rest and "carefirst_lms_user_has_access( $user->ID, $course->ID )" in rest, 'Students must only receive and update courses with active enrollment'
    assert "'public'              => false" in plugin.read('carefirst-courses/includes/post-types.php').decode(), 'Course records containing curriculum must not be publicly queryable'
    assert "'fileUrl'       => ''" in rest and "'permission_callback' => function () { return is_user_logged_in(); }" in rest, 'Private lesson files must not be exposed as public download URLs'
    assert "! carefirst_lms_user_has_access( $user->ID, $course->ID )" in rest, 'Progress must not be saved for courses without active enrollment'
    db = plugin.read('carefirst-courses/includes/db.php').decode()
    assert 'function carefirst_lms_save_progress' in db and '$wpdb->replace( carefirst_lms_table( \'progress\'' in db and 'function carefirst_lms_get_progress' in db, 'Progress must persist for the authorized student and course'
    admin = plugin.read('carefirst-courses/includes/admin-settings.php').decode()
    assert "'carefirst-students'" in admin and "'carefirst-payments'" in admin, 'Admins need enrollment and payment management screens'
    assert "carefirst_lms_is_complimentary_open( $course->ID, $price )" in frontend and "'The Matter at Hand'" in frontend, 'Only the designated Matter at Hand course can display public free registration'
    assert "carefirst_lms_is_paid_enrollment_open( $post->ID, $price )" in frontend, 'Paid registration is enabled only if the course is open and Stripe is configured'
    assert "carefirst_lms_option( 'stripe_secret' )" in frontend, 'Course cards must require a configured payment secret before showing enrollment'
    assert "'Register free'" in frontend and "'Coming soon'" in frontend, 'Intro registration and unavailable course states must be clear'

portal = (ROOT / 'inc' / 'academy-portal.php').read_text(encoding='utf-8')
assert "'/carefirst/v1/checkout'" in portal
assert "admin_post_nopriv_lakecare_complimentary_registration" in portal and "carefirst_lms_grant_manual_access( $user->ID, $course->ID, false )" in portal
assert "'manage_options'" in portal and "carefirst_lms_course_price_minor( $id ) > 0" in portal and "'The Matter at Hand'" in portal, 'Public intro enrollment must be admin-approved, title-matched, and zero-price'
assert "get_password_reset_key( $user )" in portal and 'wp_mail( $email' in portal, 'New learners must receive password setup and course instructions'
assert "user_can( $user, 'manage_options' ) || user_can( $user, 'edit_posts' )" in portal, 'Public registration must not change staff/admin accounts into student accounts'
assert 'lakecare_intro_password_setup_pending' in portal and "array( 'status' => 'revoked' )" in portal, 'Failed setup mail must not leave a new course enrollment active'
assert "function lakecare_academy_login_url()" in portal and "return $page ? get_permalink( $page ) : home_url( '/student-login/' );" in portal, 'Student Login must fall through to the enrolled student dashboard after authentication'
assert "href=\"/academy-courses/#complimentary-course-registration\"" in (ROOT / 'snapshots' / 'matters-of-the-heart.html').read_text(encoding='utf-8'), 'Matter at Hand CTAs must lead to dedicated registration'
assert "wp_safe_redirect( lakecare_academy_login_url() )" not in portal, 'Public catalog discovery should not force prospective students to sign in'
theme_functions = (ROOT / 'functions.php').read_text(encoding='utf-8')
assert "add_filter( 'carefirst_lms_demo_mode', '__return_false', 1 );" in theme_functions
logo_path = ROOT / 'assets/images/uploads/2026/04/737047E3-C762-437D-8686-34965F934A9F.png'
assert logo_path.is_file(), 'Active-theme student logo asset is missing'
assert "add_filter( 'carefirst_lms_logo_url', function ()" in theme_functions and 'get_theme_file_uri( \'assets/images/uploads/2026/04/737047E3-C762-437D-8686-34965F934A9F.png\' )' in theme_functions, 'Student dashboard logo must resolve from the active theme, not a stale staging host'
print('Academy public/private boundary checks passed.')
