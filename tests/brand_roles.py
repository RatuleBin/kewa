#!/usr/bin/env python3
"""Verify shared type roles, dashboard integration and core palette contrast."""
from pathlib import Path
import re
root = Path(__file__).resolve().parents[1]
typography = (root / 'assets/css/typography.css').read_text()
for role, family, size in [('heading', 'Judson', '40px'), ('subheading', 'Judson', '24px'),
                           ('description', 'Inter', '16px'), ('button', 'Inter', '16px')]:
    assert re.search(r'--lakecare-type-' + role + r'-family:\s*"' + family + r'"', typography)
    assert re.search(r'--lakecare-type-' + role + r':\s*' + size, typography)
assert 'footer h2,' in typography and 'font-size: inherit !important' in typography
assert '--lakecare-type-heading: 32px' in typography and '--lakecare-type-subheading: 21px' in typography
dash = (root / 'assets/css/academy-dashboard-brand.css').read_text()
for token in ('--p: #137a87', '--deep: #0b535c', '--ink: #0f172a', '--muted: #475569',
              'font-size: 40px', 'font-size: 24px', 'font-size: 16px', 'font-size: 32px', 'font-size: 21px'):
    assert token in dash, token
assert '@media (max-width: 767px)' in dash
portal = (root / 'inc/academy-portal.php').read_text()
assert "add_action( 'wp_head', 'lakecare_academy_dashboard_brand', 101 )" in portal
assert 'lakecare_uses_academy_dashboard()' in portal and 'lakecare-fonts.css' in portal

def luminance(hexcolor):
    channels = [int(hexcolor[i:i+2], 16) / 255 for i in (0, 2, 4)]
    linear = [v / 12.92 if v <= .04045 else ((v + .055) / 1.055) ** 2.4 for v in channels]
    return sum(a * b for a, b in zip(linear, (.2126, .7152, .0722)))
for color in ('137a87', '0b535c', '0f172a', '334155', '475569'):
    assert 1.05 / (luminance(color) + .05) >= 4.5, color
print('Shared brand typography, dashboard styles, and base color contrast verified.')
