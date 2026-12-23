#!/usr/bin/env python3
"""Build a reproducible WordPress theme ZIP from the maintained theme files."""
from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile, ZipInfo

ROOT = Path(__file__).resolve().parent.parent
ROOT_FILES = ('style.css', 'functions.php', 'index.php', 'header.php', 'footer.php',
              '404.php', 'page-snapshot.php', 'README.md')
DIRECTORIES = ('assets', 'snapshots', 'inc', 'templates', 'template-parts', 'bundled-plugins')


def theme_files():
    files = [ROOT / name for name in ROOT_FILES]
    for directory in DIRECTORIES:
        files.extend(path for path in (ROOT / directory).rglob('*') if path.is_file())
    for path in files:
        if not path.is_file():
            raise FileNotFoundError(path)
    return sorted(files)


def build():
    destination = ROOT / 'lakecare-theme.zip'
    temporary = destination.with_suffix('.tmp')
    try:
        with ZipFile(temporary, 'w', compression=ZIP_DEFLATED, compresslevel=9) as archive:
            for path in theme_files():
                info = ZipInfo('lakecare-fresh/' + path.relative_to(ROOT).as_posix(), (2020, 1, 1, 0, 0, 0))
                info.compress_type = ZIP_DEFLATED
                info.external_attr = 0o100644 << 16
                archive.writestr(info, path.read_bytes(), compress_type=ZIP_DEFLATED, compresslevel=9)
        temporary.replace(destination)
    finally:
        temporary.unlink(missing_ok=True)
    print(f'Built {destination.name}')


if __name__ == '__main__':
    build()
