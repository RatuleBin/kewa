#!/usr/bin/env python3
"""Check page copy without rewriting URL parameters, form values or scripts."""
from html.parser import HTMLParser
from pathlib import Path
class VisibleCopy(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.ignored = 0
        self.problems = []
    def handle_starttag(self, tag, attrs):
        if tag in ('script', 'style'): self.ignored += 1
    def handle_endtag(self, tag):
        if tag in ('script', 'style'): self.ignored -= 1
    def handle_data(self, text):
        if not self.ignored and '&' in text: self.problems.append((self.getpos(), text.strip()))
root = Path(__file__).resolve().parents[1]
for path in (root / 'snapshots').glob('*.html'):
    if path.name.endswith('-head.html'): continue
    parser = VisibleCopy()
    parser.feed(path.read_text())
    assert not parser.problems, f'{path.name}: {parser.problems}'
print('Visible snapshot copy contains no ampersands.')
