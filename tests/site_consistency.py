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
assert 'href="/care-law-school/"' in advocacy and 'Ask About This Initiative' in advocacy, 'CARE Law School card must open its restored page'
law_page = (SNAPSHOTS / 'care-law-school.html').read_text(encoding='utf-8')
for marker in ('CARE Law School', 'Currently in development', 'Program Pathway', 'CARE Law 101', 'CARE Law 102', 'Request a Workshop'):
    assert marker in law_page, f'CARE Law School page missing {marker}'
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
assert "params.get('initiative')" in (ROOT / 'assets/js/lakecare-form-submit.js').read_text(encoding='utf-8')
moh = (SNAPSHOTS / 'matters-of-the-heart.html').read_text(encoding='utf-8')
assert 'id="moh-intro-title"' in moh and 'Request Free Access' in moh, 'Free course destination or access request missing'

academy = (SNAPSHOTS / 'carefirst-academy.html').read_text(encoding='utf-8')
visible_academy = re.sub(r'<(style|script)\b[^>]*>.*?</\1\s*>', '', academy, flags=re.I | re.S)
for forbidden in ('$39.00', '$49.00', 'No reviews yet', 'data-carefirst-enroll='):
    assert forbidden not in visible_academy, f'Public Academy still contains {forbidden}'
assert 'href="/academy-courses/"' in visible_academy and 'Explore Courses' in visible_academy
assert 'href="/student-login/"' in visible_academy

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
assert 'elementor-compat.css' in login_php and 'elementor-post-[0-9]+-css' in login_php, 'Theme pages must not depend on generated Elementor post CSS'
compat_css = (ROOT / 'assets/css/elementor-compat.css').read_text(encoding='utf-8')
for marker in ('.e-con.e-con-boxed > .e-con-inner', '.elementor-widget-heading', '.elementor-icon-list-items', '.elementor-invisible'):
    assert marker in compat_css, f'Internal Elementor compatibility layer missing {marker}'

media = (SNAPSHOTS / 'care-media.html').read_text(encoding='utf-8')
for marker in ('cm-hero', 'HOW I GOT HERE', 'HEAR US OUT', 'More Stories to Come', 'cmInquiryForm', 'cmFormStatus'):
    assert marker in media, f'CARE Media missing {marker}'
assert 'Cinematic editorial direction' not in media, 'CARE Media reference layout has been overridden'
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
snapshot_runtime = (ROOT / 'functions.php').read_text(encoding='utf-8')
for cache_token in ('lakecare_daily_cache_cleanup', 'lakecare_purge_runtime_caches', 'upgrader_process_complete', 'admin_post_lakecare_run_cache_cleaner', 'check_admin_referer( \'lakecare_run_cache_cleaner\' )'):
    assert cache_token in snapshot_runtime, f'Cache cleaner missing {cache_token}'
assert 'does not remove content, accounts, bookings, course progress, or form submissions' in snapshot_runtime, 'Cache cleaner must explicitly protect user data'
assert "lakecare_snapshot_replace_div( $html, 'ekit-template-content-header', '' )" in snapshot_runtime, 'Snapshot rendering must replace captured builder header with internal theme chrome'
assert "data-elementor-type=[\"\\']footer" in snapshot_runtime and 'site-header' in (ROOT / 'page-snapshot.php').read_text(encoding='utf-8'), 'Snapshot rendering must use the theme-owned header/footer structure'
assert (ROOT / 'template-parts/site-header.php').is_file() and (ROOT / 'template-parts/site-footer.php').is_file(), 'Internal shared chrome templates are required'
chrome_css = (ROOT / 'assets/css/site-chrome.css').read_text(encoding='utf-8')
assert 'grid-template-areas: "brand . action" "navigation navigation navigation"' in chrome_css, 'Tablet navigation must have a dedicated full-width row'
assert 'position: sticky;' in chrome_css and '[aria-current="page"]' in chrome_css, 'Header should be sticky and show the current page'
assert 'current_attr' in (ROOT / 'template-parts/site-header.php').read_text(encoding='utf-8'), 'Primary links need current-page state'
assert 'var(--lakecare-color-primary-dark' in chrome_css and 'var(--lakecare-color-primary-light' in chrome_css, 'Shared chrome should use site-wide brand color tokens'
for logo in ('737047E3-C762-437D-8686-34965F934A9F.png', '737047E3-C762-437D-8686-34965F934A9F-1.png'):
    assert (ROOT / 'assets/images/uploads/2026/04' / logo).is_file(), f'Bundled shared-chrome logo missing: {logo}'
    assert logo in (ROOT / 'template-parts/site-header.php').read_text(encoding='utf-8') + (ROOT / 'template-parts/site-footer.php').read_text(encoding='utf-8'), f'Shared chrome should use bundled local logo {logo}'
for preserved_style_id in ('global-styles-inline-css', 'wp-custom-css', 'wpforms-css-vars-root'):
    assert preserved_style_id in snapshot_runtime, f'Snapshot style sanitizer must preserve WordPress-owned {preserved_style_id}'
assert 'add_action( \'wp_enqueue_scripts\', \'lakecare_snapshot_enqueue_scripts\'' not in snapshot_runtime, 'Snapshots must not enqueue captured Elementor/Elementskit JavaScript dependencies'
assert 'elementor-gf-' in snapshot_runtime and 'carefirst-lms-fonts-css' in snapshot_runtime, 'Use bundled local fonts rather than captured Google font stylesheets'
compat_css = (ROOT / 'assets/css/elementor-compat.css').read_text(encoding='utf-8')
assert ':has(> .e-con)' in compat_css and 'flex-direction: row;' in compat_css, 'Desktop snapshots need theme-owned nested-container row layouts'
assert 'flex: 1 1 100%; width: 100%;' in compat_css, 'Nested desktop columns must stack at mobile widths'
responsive_css = (ROOT / 'assets/css/responsive-overrides.css').read_text(encoding='utf-8')
for marker in ('.elementor-3359 .elementor-element-0318395 > .e-con-inner', '.elementor-251 .elementor-element-96c776b > .e-con-inner', '.elementor-251 .elementor-element-24fd2e8e .swiper-wrapper', '.elementor-location-footer.elementor-50 .elementor-element-447281e6 > .e-con-inner'):
    assert marker in responsive_css, f'Mobile/shared layout recovery missing {marker}'
assert '.elementor-location-footer .elementor-50' not in responsive_css, 'Footer root classes must not be selected as ancestor and descendant'
assert '@media (min-width: 768px) and (max-width: 1024px)' in responsive_css, 'Header and footer need a tablet breakpoint'
assert 'background-color: #0b535c !important;' in responsive_css and 'background: #fff !important;' in responsive_css, 'Theme-owned footer surface and contact card backgrounds must not rely on stripped generated CSS'
assert '.elementor-element-96468ce .elementor-button' in responsive_css and 'background: #0b535c !important' in responsive_css, 'Header call-to-action must have an explicit theme-owned treatment'
assert '.elementskit-menu-hamburger {\n\t\tdisplay: inline-flex !important;' in responsive_css, 'Mobile primary menu toggle must be visible'
menu_js = (ROOT / 'assets/js/primary-menu.js').read_text(encoding='utf-8')
assert "aria-expanded" in menu_js and "event.key !== 'Escape'" in menu_js and 'if (!openMenu && !openSubmenu) return;' in menu_js, 'Menu Escape handling must be scoped to an open menu/submenu'
assert "lakecare-primary-menu" in (ROOT / 'functions.php').read_text(encoding='utf-8'), 'Theme-owned primary menu controller must be enqueued'
design_css = (ROOT / 'assets/css/design-system.css').read_text(encoding='utf-8')
for design_token in ('--lakecare-space-1: 4px', '--lakecare-space-5: 24px', '--lakecare-space-8: 64px', '--lakecare-content-max: 1200px'):
    assert design_token in design_css, f'Missing shared spacing/layout token {design_token}'
assert 'lakecare-design-system-css' in snapshot_runtime, 'The design system stylesheet must be loaded across snapshot routes'
brand_css = (ROOT / 'assets/css/site-enhancements.css').read_text(encoding='utf-8')
for token in ('--lakecare-font-heading:', '--lakecare-font-body:', '--lakecare-color-primary:', '--lakecare-color-primary-dark:', '--lakecare-color-text:'):
    assert token in brand_css, f'Missing shared design token {token}'
assert '--wpforms-button-background-color: var(--lakecare-color-primary) !important;' in brand_css, 'WPForms default blue must be overridden by LakeCare branding'
assert '--wp--preset--color--vivid-cyan-blue: var(--lakecare-color-primary) !important;' in brand_css, 'Captured WordPress preset colors must inherit LakeCare branding'
assert '.care-privacy-2026, .moh-modern)' in brand_css, 'Matters of the Heart wrapper must inherit shared brand aliases'
assert 'background-color: var(--lakecare-color-primary-dark) !important;' in brand_css, 'Primary button hover must use the shared dark-teal token'
assert 'color: var(--lakecare-color-primary-dark);' in brand_css, 'Link hover must use the shared dark-teal token'

# The LakeCare Forms screen centrally controls availability and links to native managers.
forms_php = (ROOT / 'functions.php').read_text(encoding='utf-8')
for form_key in ('care-media', 'partnership', 'contact-us', 'booking-now', 'carefirst-academy', 'student-dashboard', 'student-login'):
    assert f"'{form_key}'" in forms_php, f'Form catalog missing {form_key}'
assert 'function lakecare_forms_admin_destination' in forms_php
assert 'function lakecare_forms_parse_recipients' in forms_php and 'separated by commas' in forms_php, 'Notification email settings should support multiple recipients'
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
brand_css = (ROOT / 'assets/css/site-enhancements.css').read_text(encoding='utf-8')
for brand_value in ('#2E4053', '#E4F1FE', '#4F5269', '#8AB7BD', '#137A87', '#F3F6F8'):
    assert brand_value.lower() in brand_css.lower(), f'Missing LakeCare reference brand color {brand_value}'
assert '"Judson"' in typography and '"Inter"' in typography, 'LakeCare reference font families must stay in the shared type system'
home_snapshot = (ROOT / 'snapshots/home.html').read_text(encoding='utf-8')
assert 'Faith & Spiritual Care (Christian-Based | Character Formation & Inner Healing)' in home_snapshot
assert home_snapshot.index('Sarah Mitchell') < home_snapshot.index('Jessica Williams') < home_snapshot.index('David Thompson') < home_snapshot.index('Rikayah Crawford') < home_snapshot.index('Jasmyn Mcdermott'), 'Homepage testimonials should follow reference carousel order'
for role in ('heading', 'subheading', 'description', 'button'):
    assert f'--lakecare-type-{role}-family:' in typography
    assert f'--lakecare-type-{role}:' in typography
# White footer text must not reach the shared footer's white contact card and policy button.
assert ':is(footer,' not in brand_css and 'footer:not(.lc-site-footer)' in brand_css, 'Generic white footer text must exclude the shared footer'
assert '.lc-site-footer.lc-site-footer :is(p, li, a) { color: var(--lc-footer-text) !important; }' in chrome_css, 'Shared footer text must keep its own palette over global text colors'
assert '.lc-site-footer__contact { --lc-footer-heading: var(--lakecare-color-primary-dark' in chrome_css, 'White contact card must use dark text'
print(f'Checked {len(PAGES)} page snapshots, shared routes, and typography roles.')
