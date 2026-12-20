#!/usr/bin/env python3
from pathlib import Path
from html.parser import HTMLParser

root = Path(__file__).resolve().parents[1]
class Images(HTMLParser):
    def __init__(self):
        super().__init__(); self.images = {}
    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == 'img' and attrs.get('src', '').startswith('{{LAKECARE_THEME}}/assets/images/lakecare-'):
            self.images[attrs['src'].split('/')[-1]] = attrs

parser = Images()
parser.feed((root / 'snapshots/lake-care.html').read_text())
for name in ('hero', 'academy', 'advocacy', 'next', 'media', 'ecosystem'):
    filename = f'lakecare-{name}.jpg'
    assert filename in parser.images and parser.images[filename].get('alt')
    assert (root / 'assets/images' / filename).is_file()
    if name != 'hero': assert parser.images[filename].get('loading') == 'lazy'
print('All six LakeCare section images are local and have alternative text.')
