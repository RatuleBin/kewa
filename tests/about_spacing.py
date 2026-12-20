#!/usr/bin/env python3
"""Guard against stacking captured minimum heights and oversized section padding."""
from pathlib import Path
root = Path(__file__).resolve().parents[1]
css = (root / 'assets/css/site-enhancements.css').read_text()
assert 'About Us: remove stacked Elementor minimum heights' in css
section = css.split('/* About Us: remove stacked Elementor minimum heights', 1)[1]
for marker in ('.elementor-element-6e88d4b', '.elementor-element-6b48f85', '--min-height: 0px',
               '.elementor-element-e379ddb', '.elementor-element-f0895ac', '.elementor-element-b2b9d90',
               'clamp(56px, 5vw, 76px)', 'padding-top: 44px', 'padding: 30px 24px'):
    assert marker in section, marker
assert section.count('min-height: 0 !important') >= 3
print('About page spacing safeguards passed.')
