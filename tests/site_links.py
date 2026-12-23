#!/usr/bin/env python3
"""Check snapshot routes and fragment targets; dynamic WordPress content is noted explicitly."""
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import unquote, urlsplit, parse_qs
import re

ROOT = Path(__file__).resolve().parents[1]
class Page(HTMLParser):
    def __init__(self):
        super().__init__()
        self.ids, self.links = set(), []
    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if attrs.get('id'): self.ids.add(attrs['id'])
        if tag == 'a' and 'href' in attrs: self.links.append(attrs['href'])

pages = {}
for path in (ROOT / 'snapshots').glob('*.html'):
    if path.name.endswith('-head.html'): continue
    page = Page()
    page.feed(re.sub(r'<(style|script)\b[^>]*>.*?</\1\s*>', '', path.read_text(), flags=re.I | re.S))
    # Rendered snapshots have a focusable content target added in functions.php.
    page.ids.add('content')
    pages[path.stem] = page
links = 0
for slug, page in pages.items():
    for href in page.links:
        links += 1
        assert href and href not in ('#', 'javascript:void(0)', 'javascript:;'), f'{slug}: placeholder link {href!r}'
        url = urlsplit(href)
        if url.scheme or url.netloc or href.startswith('{{'): continue
        target = url.path.strip('/') if url.path else slug
        if url.path == '/': target = 'home'
        if target in ('academy-courses', 'wp-login.php'): continue  # LMS-generated public catalog and WordPress login endpoints.
        assert target in pages, f'{slug}: unknown route {href}'
        if url.fragment:
            assert unquote(url.fragment) in pages[target].ids, f'{slug}: missing destination {href}'
assert 'https://lakecare.com' not in pages['privacy-policy'].links, 'Privacy website link must point to the current site'
community = pages['care-community-youth']
programs = {parse_qs(urlsplit(h).query).get('program', [''])[0] for h in community.links}
workshops = {parse_qs(urlsplit(h).query).get('workshop', [''])[0] for h in community.links}
assert 'The CARE Project' not in programs and 'The CARE Project' not in workshops, 'Retired CARE Project must not be advertised'
assert any(name.startswith('CARE Community Youth') for name in workshops), 'CARE Community Youth workshop inquiries must identify the requested workshop'
print(f'Checked {links} links and internal fragments across {len(pages)} snapshots.')
