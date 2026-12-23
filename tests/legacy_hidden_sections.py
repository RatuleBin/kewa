#!/usr/bin/env python3
"""Legacy page sections hidden at every breakpoint must not depend on remote Elementor CSS."""
from html.parser import HTMLParser
from pathlib import Path

root = Path(__file__).resolve().parents[1]
class Sections(HTMLParser):
    def __init__(self):
        super().__init__()
        self.count = 0
    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        classes = set(attrs.get('class', '').split())
        if {'elementor-hidden-desktop', 'elementor-hidden-tablet', 'elementor-hidden-mobile'} <= classes:
            assert 'hidden' in attrs, 'All-breakpoint hidden section lacks hidden attribute'
            self.count += 1

for slug, expected in [('lake-care', 6), ('care-community-youth', 4)]:
    html = (root / 'snapshots' / (slug + '.html')).read_text()
    parser = Sections()
    parser.feed(html)
    assert parser.count == expected, (slug, parser.count)
    css = (root / 'assets/css/snapshots' / (slug + '.css')).read_text()
    assert '.elementor-hidden-desktop.elementor-hidden-tablet.elementor-hidden-mobile[hidden] { display: none !important; }' in css
    if slug == 'care-community-youth':
        assert '>Enroll Now</span>' not in html
print('Legacy sections and inquiry labels OK')
