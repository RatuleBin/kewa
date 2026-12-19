#!/usr/bin/env python3
"""Verify that the distributable contains the complete, current theme."""
from pathlib import Path
import importlib.util
import sys
from zipfile import ZipFile

sys.dont_write_bytecode = True
ROOT = Path(__file__).resolve().parent.parent
spec = importlib.util.spec_from_file_location('theme_builder', ROOT / 'scripts/build_theme_zip.py')
builder = importlib.util.module_from_spec(spec)
spec.loader.exec_module(builder)
expected = {'lakecare-fresh/' + path.relative_to(ROOT).as_posix(): path for path in builder.theme_files()}
with ZipFile(ROOT / 'lakecare-theme.zip') as archive:
    names = archive.namelist()
    assert len(names) == len(set(names)), 'Duplicate ZIP entries'
    assert set(names) == set(expected), 'Theme ZIP file list does not match source'
    assert archive.testzip() is None, 'Corrupt ZIP entry'
    for name, path in expected.items():
        assert archive.read(name) == path.read_bytes(), f'Stale ZIP entry: {name}'
print(f'Checked {len(expected)} packaged theme files.')
