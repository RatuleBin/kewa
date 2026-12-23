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
    assert "'Enroll now · %s'" not in frontend and "$price = carefirst_lms_course_price_minor" not in frontend, 'Default public enrollment labels must not expose unconfirmed pricing'
    helpers = plugin.read('carefirst-courses/includes/helpers.php').decode()
    assert "carefirst_lms_option( 'payment_mode', 'stripe' )" in helpers, 'Live enrollment must default to payment-verified mode'

portal = (ROOT / 'inc' / 'academy-portal.php').read_text(encoding='utf-8')
assert 'prospective students' in portal.lower() and "'/carefirst/v1/checkout'" in portal
assert "wp_safe_redirect( lakecare_academy_login_url() )" not in portal, 'Public catalog discovery should not force prospective students to sign in'
theme_functions = (ROOT / 'functions.php').read_text(encoding='utf-8')
assert "add_filter( 'carefirst_lms_demo_mode', '__return_false', 1 );" in theme_functions
logo_path = ROOT / 'assets/images/uploads/2026/04/737047E3-C762-437D-8686-34965F934A9F.png'
assert logo_path.is_file(), 'Active-theme student logo asset is missing'
assert "add_filter( 'carefirst_lms_logo_url', function ()" in theme_functions and 'get_theme_file_uri( \'assets/images/uploads/2026/04/737047E3-C762-437D-8686-34965F934A9F.png\' )' in theme_functions, 'Student dashboard logo must resolve from the active theme, not a stale staging host'
print('Academy public/private boundary checks passed.')
