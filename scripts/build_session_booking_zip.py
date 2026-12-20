#!/usr/bin/env python3
"""Build the installable booking plugin while preserving its existing folder name."""
from pathlib import Path
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED
import shutil

ROOT = Path(__file__).resolve().parent.parent
SOURCE = ROOT / 'plugins/session-booking'
PREFIX = 'session-booking-1-FJQCW9NF2vYM29c4/'
OUTPUT = ROOT / 'session-booking-1.6.2.zip'
with ZipFile(OUTPUT, 'w', ZIP_DEFLATED, compresslevel=9) as archive:
    for path in sorted(p for p in SOURCE.rglob('*') if p.is_file()):
        info = ZipInfo(PREFIX + path.relative_to(SOURCE).as_posix(), (2020, 1, 1, 0, 0, 0))
        info.compress_type = ZIP_DEFLATED
        info.external_attr = 0o100644 << 16
        archive.writestr(info, path.read_bytes(), compress_type=ZIP_DEFLATED, compresslevel=9)
shutil.copyfile(OUTPUT, ROOT / 'bundled-plugins/session-booking.zip')
print(f'Built {OUTPUT.name} and bundled plugin.')
