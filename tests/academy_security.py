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
    helpers = plugin.read('carefirst-courses/includes/helpers.php').decode()
    assert "carefirst_lms_option( 'payment_mode', 'stripe' )" in helpers, 'Live enrollment must default to payment-verified mode'

portal = (ROOT / 'inc' / 'academy-portal.php').read_text(encoding='utf-8')
assert 'prospective students' in portal.lower() and "'/carefirst/v1/checkout'" in portal
assert "wp_safe_redirect( lakecare_academy_login_url() )" not in portal, 'Public catalog discovery should not force prospective students to sign in'
assert "add_filter( 'carefirst_lms_demo_mode', '__return_false', 1 );" in (ROOT / 'functions.php').read_text(encoding='utf-8')
print('Academy public/private boundary checks passed.')
