#!/usr/bin/env python3
"""Check shared snapshot structure without needing a WordPress installation."""
from html.parser import HTMLParser
from collections import Counter, defaultdict
from pathlib import Path
import re

ROOT = Path(__file__).resolve().parent.parent
SNAPSHOTS = ROOT / 'snapshots'
PAGES = sorted(p for p in SNAPSHOTS.glob('*.html') if not p.name.endswith('-head.html'))
SLUGS = {p.stem for p in PAGES} | {'academy-courses'}
IMAGE_PAGE_USAGE = defaultdict(set)
IMAGE_CSS_USAGE = defaultdict(set)

class Snapshot(HTMLParser):
    def __init__(self):
        super().__init__()
        self.h1 = 0
        self.footer = 0
        self.links = []
        self.images = []
        self.ids = Counter()
        self.unsafe_blank_links = []

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if attrs.get('id'): self.ids[attrs['id']] += 1
        if tag == 'a' and attrs.get('target') == '_blank' and not set(attrs.get('rel', '').split()) & {'noopener', 'noreferrer'}:
            self.unsafe_blank_links.append(attrs.get('href', ''))
        if tag == 'h1': self.h1 += 1
        if tag == 'footer': self.footer += 1
        if tag == 'a' and 'href' in attrs: self.links.append(attrs['href'])
        if tag == 'img' and 'src' in attrs: self.images.append(attrs['src'])

for path in PAGES:
    source = path.read_text(encoding='utf-8')
    cleaned = re.sub(r'<(style|script)\b[^>]*>.*?</\1\s*>', '', source, flags=re.I | re.S)
    page = Snapshot()
    page.feed(cleaned)
    for image in page.images:
        IMAGE_PAGE_USAGE[image].add(path.stem)
    assert not [id for id, count in page.ids.items() if count > 1], f'{path.name}: duplicate element IDs'
    assert not page.unsafe_blank_links, f'{path.name}: unsafe target=_blank links'
    assert (SNAPSHOTS / (path.stem + '-head.html')).exists(), f'{path.name}: missing head'
    assert (ROOT / 'assets/css/snapshots' / (path.stem + '.css')).exists(), f'{path.name}: missing CSS'
    if path.stem == 'student-dashboard':
        assert 'id="cfd-app"' in source, 'dashboard plugin mount missing'
        continue  # The dashboard deliberately owns its UI and chrome.
    assert page.h1 == 1, f'{path.name}: expected one H1, got {page.h1}'
    assert page.footer == 1, f'{path.name}: expected shared footer'
    for href in page.links:
        if not href.startswith('/') or href.startswith('//'): continue
        target = href.split('#', 1)[0].split('?', 1)[0].strip('/')
        if target and not target.startswith('wp-'):
            assert target in SLUGS, f'{path.name}: unknown page {href}'
    for src in page.images:
        if src.startswith('{{LAKECARE_THEME}}/assets/'):
            assert (ROOT / src.replace('{{LAKECARE_THEME}}/', '')).is_file(), f'{path.name}: missing image {src}'

# Content imagery must remain page-specific; the shared LakeCare logo is the sole exception.
for image, pages in IMAGE_PAGE_USAGE.items():
    if len(pages) > 1:
        assert '737047E3-C762-437D-8686-34965F934A9F' in image, f'Reused page image {image}: {sorted(pages)}'
for stylesheet in (ROOT / 'assets/css/snapshots').glob('*.css'):
    css = stylesheet.read_text(encoding='utf-8')
    for raw_image in re.findall(r'url\((.*?)\)', css, flags=re.I):
        image = raw_image.strip().strip(chr(34) + chr(39))
        if re.search(r'\.(?:jpe?g|png|webp|gif|avif)(?:[?#]|$)', image, flags=re.I):
            IMAGE_CSS_USAGE[image].add(stylesheet.stem)
for image, stylesheets in IMAGE_CSS_USAGE.items():
    if len(stylesheets) > 1:
        assert '737047E3-C762-437D-8686-34965F934A9F' in image, f'Reused CSS page image {image}: {sorted(stylesheets)}'

advocacy = (SNAPSHOTS / 'care-advocacy.html').read_text(encoding='utf-8')
assert re.search(r'href="/matters-of-the-heart/#moh-intro-title"[^>]*>\s*Explore Free Course', advocacy), 'Free course link must lead to the course details'
assert 'Matters of the Heart is CARE Advocacy’s flagship' in advocacy, 'Flagship status must remain explicit'
assert 'Individual inner-healing support is a separate service' in advocacy and 'Ask About Individual Care' in advocacy, 'Inner-healing services must be distinct and inquiry-led'
assert 'href="/care-law-school/"' in advocacy and 'Ask About This Initiative' in advocacy, 'CARE Law School card must open its restored page'
law_page = (SNAPSHOTS / 'care-law-school.html').read_text(encoding='utf-8')
for marker in ('CARE Law School', 'Currently in development', 'Program Pathway', 'public overview describes the program purpose', 'Request Program Updates'):
    assert marker in law_page, f'CARE Law School page missing {marker}'
assert 'CARE Law 101' not in law_page and 'CARE Law 102' not in law_page, 'Internal curriculum breakdowns must not appear on public CARE Law School page'
# Footer must sit outside the main content, and use the same shared markup as About Us.
class FooterPlacement(HTMLParser):
    def __init__(self):
        super().__init__()
        self.main_depth = 0
        self.footer_in_main = False
    def handle_starttag(self, tag, attrs):
        if tag == 'main': self.main_depth += 1
        if tag == 'footer' and self.main_depth: self.footer_in_main = True
    def handle_endtag(self, tag):
        if tag == 'main': self.main_depth -= 1
law_placement = FooterPlacement()
law_placement.feed(law_page)
assert not law_placement.footer_in_main and law_placement.main_depth == 0, 'CARE Law School footer must be outside the closed main element'
about_footer = re.search(r'<footer\b.*?</footer>', (SNAPSHOTS / 'about-us.html').read_text(encoding='utf-8'), re.S)
law_footer = re.search(r'<footer\b.*?</footer>', law_page, re.S)
assert about_footer and law_footer and about_footer.group() == law_footer.group(), 'CARE Law School must use the shared footer markup'

law_routes_php = (ROOT / 'functions.php').read_text(encoding='utf-8')
assert "'care-law-school' => array( 'title' => 'CARE Law School'" in law_routes_php, 'CARE Law School needs a registered snapshot route'
assert "get_page_by_path( 'care-law-school'" in law_routes_php, 'Missing CARE Law School route must be provisioned on active sites'
assert 'Currently in development with release updates forthcoming' in advocacy
partnership = (SNAPSHOTS / 'partnership.html').read_text(encoding='utf-8')
assert 'portal is still in setup and is not available for use' in partnership and 'not provided through public links' in partnership, 'Partner portal availability and restricted-resource boundary must be explicit'
assert "params.get('initiative')" in (ROOT / 'assets/js/lakecare-form-submit.js').read_text(encoding='utf-8')
moh = (SNAPSHOTS / 'matters-of-the-heart.html').read_text(encoding='utf-8')
assert 'id="moh-intro-title"' in moh and 'Register for Free Course' in moh, 'Complimentary course registration CTA or overview missing'
assert 'active participation in sanctification' in moh and 'enrollment and course access are confirmed separately' in moh, 'Formation and access messaging must stay accurate'
assert 'Ask About Individual Enrollment' in moh and 'Enroll as an Individual' not in moh, 'Inquiry CTA must not imply immediate enrollment'

academy = (SNAPSHOTS / 'carefirst-academy.html').read_text(encoding='utf-8')
visible_academy = re.sub(r'<(style|script)\b[^>]*>.*?</\1\s*>', '', academy, flags=re.I | re.S)
for forbidden in ('$39.00', '$49.00', 'No reviews yet', 'data-carefirst-enroll='):
    assert forbidden not in visible_academy, f'Public Academy still contains {forbidden}'
assert 'href="/academy-courses/"' in visible_academy and 'Explore Courses' in visible_academy
assert 'href="/student-login/"' in visible_academy

care_next = (SNAPSHOTS / 'care-next.html').read_text(encoding='utf-8')
partnership_page = (SNAPSHOTS / 'partnership.html').read_text(encoding='utf-8')
for pathway in ('CARE Faith Youth', 'CARE Community Youth'):
    assert pathway in care_next and pathway in partnership_page, f'Exact CARE Next pathway name missing from public program/partnership pages: {pathway}'
assert 'inquiry_type=CARE%20Next%20Program%20Inquiry' in care_next and 'initiative=CARE%20Faith%20Youth%20and%20CARE%20Community%20Youth' in care_next, 'Youth program inquiries must route with both named pathways'
for slug in ('care-next', 'care-faith-youth', 'care-community-youth'):
    youth_page = (SNAPSHOTS / f'{slug}.html').read_text(encoding='utf-8')
    workshop_urls = re.findall(r'href="([^"]*inquiry_type=Request%20a%20Workshop[^"]*)"', youth_page)
    assert workshop_urls and all('workshop=' in url for url in workshop_urls), f'{slug} workshop inquiries must name a specific workshop'
assert 'href="#community-workshops"' in (SNAPSHOTS / 'care-community-youth.html').read_text(encoding='utf-8'), 'Generic community workshop CTA should direct visitors to named workshop choices'
assert 'partnership/#partnership-inquiry-form' in care_next, 'Organizational partnership CTA must use the dedicated partnership form'

login_snapshot = (SNAPSHOTS / 'student-login.html').read_text(encoding='utf-8')
assert 'lc-login-eyebrow' in login_snapshot and 'STUDENT PORTAL' in login_snapshot
assert 'olive-koala-859332.hostingersite.com' not in login_snapshot, 'Login and password-reset links must stay on the active WordPress site'
login_php = (ROOT / 'functions.php').read_text(encoding='utf-8')
assert "~<form\\b" in login_php and "~<a\\b" in login_php, 'Login and reset links must be localized with valid regexes'
image_cleanup = (ROOT / 'assets/css/site-enhancements.css').read_text(encoding='utf-8')
assert 'body img {' in image_cleanup and 'background-color: transparent !important' in image_cleanup and 'box-shadow: none !important' in image_cleanup, 'Theme image styling should remove colored backgrounds and borders/shadows'
reset_page = (SNAPSHOTS / 'student-password-reset.html').read_text(encoding='utf-8')
for marker in ('Reset your password', 'LAKECARE_PASSWORD_RESET_FORM', 'lc-password-reset-mark', 'one-time reset link', 'For your privacy', '/student-login/'):
    assert marker in reset_page, f'Password reset page missing {marker}'
for marker in ('Username or email address', 'get_password_reset_key', 'wp_mail(', 'wp_verify_nonce', 'admin_post_nopriv_lakecare_password_reset_request', 'lc_reset_rate_'):
    assert marker in login_php, f'Password reset flow missing {marker}'

media = (SNAPSHOTS / 'care-media.html').read_text(encoding='utf-8')
for marker in ('cm-hero', 'HOW I GOT HERE', 'HEAR US OUT', 'More Stories to Come', 'cmInquiryForm', 'cmFormStatus'):
    assert marker in media, f'CARE Media missing {marker}'
assert 'First Production Priority' in media and 'Official artwork and trailer forthcoming' in media and media.count('In Development') >= 2, 'Both CARE Media productions must remain in development until promotional assets are finalized'
assert 'Future Production' in media and 'CARE Talks: Youth Edition' in media, 'Hear Us Out must remain a future production'
for category in ('Media & Press Inquiries', 'Creative Collaborations', 'Production Partnerships', 'Story Submissions', 'General Inquiries'):
    assert f'value="{category}"' in media, f'CARE Media inquiry category missing: {category}'
assert 'Cinematic editorial direction' not in media, 'CARE Media reference layout has been overridden'
for legacy in ('CARE Project Program Implementation', 'Lake Career Consulting', 'LinkedIn'):
    assert all(legacy.casefold() not in page.read_text(encoding='utf-8').casefold() for page in SNAPSHOTS.glob('*.html')), f'Retired/unapproved public reference remains: {legacy}'
about_us = (SNAPSHOTS / 'about-us.html').read_text(encoding='utf-8')
lakecare_about = (SNAPSHOTS / 'lake-care.html').read_text(encoding='utf-8')
team_page = (SNAPSHOTS / 'our-team.html').read_text(encoding='utf-8')
belief = 'meaningful, sustainable growth begins with addressing the internal foundations that shape how people think, respond, make decisions and navigate life'
assert belief in about_us.casefold() and belief in lakecare_about.casefold(), 'About pages must share the current belief statement'
assert 'How We Work with Individuals and Organizations' in about_us and 'Our Ecosystem' in lakecare_about, 'About Us and About LakeCare should retain distinct purposes'
assert 'Team profiles are being reviewed' in team_page and 'Approved team members, biographies, photographs and current roles will be added after confirmation.' in team_page, 'Our Team must withhold unapproved profiles and affiliations'
media_css = (ROOT / 'assets/css/snapshots/care-media.css').read_text(encoding='utf-8')
assert 'Cinematic editorial direction' not in media_css, 'Enqueued CARE Media CSS must not override the reference layout'
assert "--cm-font-display: 'Judson', Georgia, serif;" in media_css
assert 'clamp(3.1rem, 5.8vw, 4.5rem)' in (ROOT / 'assets/css/site-enhancements.css').read_text(encoding='utf-8')
assert 'cmSubmitInquiry(event)' not in media, 'CARE Media must use the server-backed inquiry form'
form_js = (ROOT / 'assets/js/lakecare-form-submit.js').read_text(encoding='utf-8')
assert "classList.add('lakecare-form-feedback', 'is-visible')" in form_js

about = (SNAPSHOTS / 'about-us.html').read_text(encoding='utf-8')
about_css = (ROOT / 'assets/css/site-enhancements.css').read_text(encoding='utf-8')
assert 'max-width: 1624px !important' in about_css and 'padding-top: 125px !important' in about_css, 'About Us paired sections should follow the supplied width and vertical spacing reference'
assert 'grid-template-columns: minmax(0, 1.08fr) minmax(0, .92fr) !important' in about_css and 'max-width: 1720px !important' in about_css, 'About Us partner list should have a wider desktop column'
assert 'About Us partner section: one balanced layout' in about_css and 'grid-template-columns: minmax(0, 1.05fr) minmax(0, .95fr)' in about_css and '@media (max-width: 980px)' in about_css, 'About Us partner section should have a balanced responsive layout'
assert 'href="/our-team/"' in about, 'About Us team link missing'
for image in ('about-community.jpg', 'about-students.jpg'):
    assert image in about and (ROOT / 'assets/images' / image).is_file(), f'About Us image missing: {image}'
for href in ('/partnership/', '/booking-now/'):
    assert f'href="{href}"' in about, f'About Us link missing: {href}'
brand_css = (ROOT / 'assets/css/site-enhancements.css').read_text(encoding='utf-8')
for token in ('--lakecare-font-heading:', '--lakecare-font-body:', '--lakecare-color-primary:', '--lakecare-color-primary-dark:', '--lakecare-color-text:'):
    assert token in brand_css, f'Missing shared design token {token}'
assert '.care-privacy-2026, .moh-modern)' in brand_css, 'Matters of the Heart wrapper must inherit shared brand aliases'
assert 'background-color: var(--lakecare-color-primary-dark) !important;' in brand_css, 'Primary button hover must use the shared dark-teal token'
assert 'color: var(--lakecare-color-primary-dark);' in brand_css, 'Link hover must use the shared dark-teal token'

# The LakeCare Forms screen centrally controls availability and links to native managers.
forms_php = (ROOT / 'functions.php').read_text(encoding='utf-8')
for form_key in ('care-media', 'partnership', 'contact-us', 'booking-now', 'carefirst-academy', 'student-dashboard', 'student-login'):
    assert f"'{form_key}'" in forms_php, f'Form catalog missing {form_key}'
assert 'function lakecare_forms_admin_destination' in forms_php
assert 'function lakecare_forms_parse_recipients' in forms_php and 'separated by commas' in forms_php, 'Notification email settings should support multiple recipients'
assert "wp_mail( $settings['recipient'], '[' . get_bloginfo( 'name' ) . '] ' . $catalog[ $key ]['label'], $body, $headers )" in forms_php, 'CARE Media inbox notification must use the configured designated recipient list'
assert "'Media & Press Inquiries', 'Creative Collaborations', 'Production Partnerships', 'Story Submissions', 'General Inquiries'" in forms_php, 'CARE Media server must accept only the intended inquiry categories'
assert 'CARE Media inquiries and story submissions' in forms_php and 'Confirm these are the designated recipients' in forms_php, 'Admin must be prompted to verify recipient configuration and delivery'
assert "add_menu_page( 'LakeCare Admin', 'LakeCare'" in forms_php and 'function lakecare_admin_dashboard()' in forms_php
for destination in ('lakecare-forms-inbox', 'ssb-bookings', 'ssb-settings', 'ssb-emails', 'lakecare-academy', 'users.php'):
    assert destination in forms_php, f'Backend manager destination missing {destination}'
booking_php = (ROOT / 'plugins/session-booking/session-booking.php').read_text(encoding='utf-8')
assert 'public static function form_is_enabled()' in booking_php
assert booking_php.count('if ( ! self::form_is_enabled() )') >= 3, 'Booking frontend and AJAX handlers must honor the backend availability switch'
assert 'color: #fff !important;' in (ROOT / 'assets/css/site-enhancements.css').read_text(encoding='utf-8').split('Booking Now hero headings are white over the dark hero background.')[-1], 'Booking Now hero title and subtitle must be white'
assert 'function lakecare_forms_smtp_errors' in forms_php and "add_filter( 'pre_wp_mail', 'lakecare_forms_block_mail_if_smtp_invalid'" in forms_php
assert '$mailer->isSMTP();' in forms_php and '$mailer->SMTPAutoTLS' in forms_php, 'Configured mail must use the selected SMTP transport and encryption mode'
assert r'str_replace( "\0",' in forms_php and 'smtp_clear_password' in forms_php, 'SMTP password handling must preserve special characters and support clearing'

typography = (ROOT / 'assets/css/typography.css').read_text(encoding='utf-8')
for role in ('heading', 'subheading', 'description', 'button'):
    assert f'--lakecare-type-{role}-family:' in typography
    assert f'--lakecare-type-{role}:' in typography
home_copy = (SNAPSHOTS / 'home.html').read_text(encoding='utf-8')
assert re.search(r'<div\b[^>]*id="xs_client_2"[^>]*\bhidden(?:\s|>)', home_copy), 'Home page affiliate section must stay hidden pending approval'
for required in ('>LakeCare\n</h1>', 'Rooted in Healing. Built for Growth.', 'LakeCare develops intentional programs, resources and partnerships that support spiritual formation, character development, personal growth and life readiness.', 'We believe meaningful, sustainable growth begins with addressing the internal foundations'):
    assert required in home_copy, f'Missing approved homepage messaging: {required}'
assert 'Care first, grow well.' not in home_copy and 'Equipping identity. Strengthening character.' not in home_copy, 'Competing homepage taglines must be removed'
for public_snapshot in SNAPSHOTS.glob('*.html'):
    assert 'CARE Project Program Implementation' not in public_snapshot.read_text(encoding='utf-8'), f'Retired CARE Project still appears in {public_snapshot.name}'
assert 'LinkedIn</span>' not in ''.join(path.read_text(encoding='utf-8') for path in SNAPSHOTS.glob('*.html')), 'Unverified LinkedIn item must not be shown'
heart_page = (SNAPSHOTS / 'matters-of-the-heart.html').read_text(encoding='utf-8')
assert heart_page.count('href="/academy-courses/#complimentary-course-registration"') == 2, 'Both Matter at Hand CTAs must open dedicated complimentary registration'
academy = (SNAPSHOTS / 'carefirst-academy.html').read_text(encoding='utf-8')
assert 'href="/academy-courses/"' in academy and 'href="/student-login/"' in academy, 'Academy must separate prospective course discovery from student login'
expected_header_routes = {'/', '/lake-care/', '/carefirst-academy/', '/student-login/', '/student-dashboard/', '/care-advocacy/', '/care-next/', '/care-faith-youth/', '/care-community-youth/', '/care-media/', '/partnership/'}
for page in SNAPSHOTS.glob('*.html'):
    if page.name.endswith('-head.html') or page.name == 'student-dashboard.html':
        continue  # The authenticated LMS dashboard intentionally has its own private application chrome.
    markup = page.read_text(encoding='utf-8')
    if 'id="menu-primary-menu"' in markup:
        start = markup.index('id="menu-primary-menu"')
        end = markup.index('</ul><div class="elementskit-nav-identity-panel">', start)
        header = markup[start:end]
    elif page.name == 'student-password-reset.html':
        start = markup.index('<nav class="lc-reset-desktop-nav"')
        end = markup.index('</nav>', start)
        header = markup[start:end]
    else:
        continue
    routes = set(re.findall(r'href="([^"]+)"', header))
    assert routes == expected_header_routes, f'Header navigation differs on {page.name}: missing {expected_header_routes - routes}, extra {routes - expected_header_routes}'
print(f'Checked {len(PAGES)} page snapshots, shared routes, and typography roles.')
