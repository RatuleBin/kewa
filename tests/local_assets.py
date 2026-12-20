#!/usr/bin/env python3
"""Check theme-owned image/font references and recorded dependencies."""
from pathlib import Path
import re
root = Path(__file__).resolve().parents[1]
for path in (root / 'snapshots').glob('*.html'):
    text = path.read_text()
    assert 'images.unsplash.com/' not in text, f'external stock image in {path.name}'
    for asset in re.findall(r'\{\{LAKECARE_THEME\}\}/(assets/[^"\'<>\s?]+)', text):
        assert (root / asset).is_file(), f'{path.name}: missing {asset}'
css_path = root / 'assets/css/fonts/lakecare-fonts.css'
for asset in re.findall(r'url\(([^)]+)\)', css_path.read_text()):
    assert (css_path.parent / asset).is_file(), f'missing font {asset}'
for name in ('inter', 'judson'):
    assert (css_path.parent / (name + '-LICENSE.txt')).is_file()
print('Bundled snapshot assets and font files verified.')
