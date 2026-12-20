#!/usr/bin/env python3
"""The reset page chrome must not require captured Elementor header/footer CSS."""
from html.parser import HTMLParser
from pathlib import Path

root = Path(__file__).resolve().parents[1]
class Parse(HTMLParser):
    def __init__(self):
        super().__init__(); self.tags=[]; self.links=[]
    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs); self.tags.append((tag, attrs))
        if tag == 'a': self.links.append(attrs.get('href'))

p = Parse(); html = (root/'snapshots/student-password-reset.html').read_text(); p.feed(html)
assert sum(tag=='header' for tag, _ in p.tags) == 1
assert sum(tag=='main' for tag, _ in p.tags) == 1
assert sum(tag=='footer' for tag, _ in p.tags) == 1
assert any(tag=='details' and 'lc-reset-mobile-menu' in a.get('class','') for tag,a in p.tags)
assert not any('elementor-' in a.get('class', '') for tag,a in p.tags if tag in ('header','footer'))
for link in ['/student-login/','/student-dashboard/','/booking-now/','/privacy-policy/','/contact-us/']:
    assert link in p.links, link
assert '<!-- LAKECARE_PASSWORD_RESET_FORM -->' in html
css = (root/'assets/css/site-enhancements.css').read_text()
for name in ('lc-reset-header', 'lc-reset-mobile-menu', 'lc-reset-footer', 'max-width: 1100px', 'max-width: 600px'):
    assert name in css
print('Reset page standalone header, navigation and footer checks passed.')
