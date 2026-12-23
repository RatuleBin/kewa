#!/usr/bin/env python3
"""Guard the two updated page structures and their scoped responsive UI."""
from pathlib import Path
from html.parser import HTMLParser

root = Path(__file__).resolve().parents[1]
about = (root / 'snapshots/about-us.html').read_text()
for text in ('Schools and Educational Institutions', 'Nonprofits and Community Organizations',
             'Workforce Development Programs', 'Youth and Young Adult Programs',
             'Corporate Teams and Leadership Groups', 'Personal and Professional Development Programs',
             'Character and Leadership Development', 'Emotional Intelligence and Life Skills Training',
             'Workshops, Courses and Long-Term Programming'):
    assert text in about, text
assert 'CARE Project Program Implementation' not in about, 'retired CARE Project must not be advertised'
assert 'href="/our-team/"' in about and 'about-community.jpg' in about
reset = (root / 'snapshots/student-password-reset.html').read_text()
assert 'id="lc-reset-intro"' in reset and '<!-- LAKECARE_PASSWORD_RESET_FORM -->' in reset
css = (root / 'assets/css/site-enhancements.css').read_text()
for marker in ('.lc-reset-status-error', '.lc-password-reset-form-slot', '.elementor-element-e379ddb',
               '.elementor-element-2d9c5fa', '.elementor-element-98fde69', '@media (max-width: 520px)'):
    assert marker in css, marker
php = (root / 'functions.php').read_text()
assert "add_action( 'template_redirect', 'lakecare_password_reset_nocache', 1 )" in php
assert "'reset_error' => 'expired'" in php
print('About section and password reset UI checks passed.')
