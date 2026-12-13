"""Pinned GPL binding inventory shared by packaging and verification tools."""
import hashlib
import json
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
CONFIG = json.loads((ROOT / 'scripts/runtime-bindings.json').read_text(encoding='utf-8'))
NOTICE_DIRECTORY = 'licenses/gramps-connect'


def provenance_notice():
    return (
        '# Cairo/Pango stand-ins\n\nCopyright (C) 2026 Doug Blank. GPL-3.0-or-later.\n'
        'Source: https://github.com/' + CONFIG['repository'] + '/tree/' + CONFIG['commit']
        + '/' + CONFIG['source_directory'] + '\n\n'
        'Only cairo/__init__.py, gi/repository/Pango.py and PangoCairo.py are included, unchanged.\n'
        'The worker creates empty Python package initializers in memory.\n'
        'The remaining Gramps Connect application is not included.\n')


def checked(raw, expected, name):
    if hashlib.sha256(raw).hexdigest() != expected:
        raise ValueError('Approved GPL binding checksum mismatch: ' + name)
    return raw


def verify(runtime, manifest):
    """Reject unknown bindings and provenance, including old test-only manifests."""
    if (manifest.get('renderer_bindings') != CONFIG or 'test_only_replacements' in manifest
            or 'test_activation' in manifest):
        raise ValueError('Runtime must use the reviewed GPL binding provenance')
    for directory in ['cairo', 'gi']:
        actual = {p.relative_to(runtime).as_posix() for p in (runtime / directory).rglob('*')
                  if p.is_file() and '__pycache__' not in p.parts}
        expected = {name for name in CONFIG['files'] if name.startswith(directory + '/')}
        expected |= {name + suffix for name in expected for suffix in ['.gz', '.br']}
        if actual != expected:
            raise ValueError('Unexpected or missing packaged binding files: ' + directory)
    for name, checksum in CONFIG['files'].items():
        checked((runtime / name).read_bytes(), checksum, name)
        row = manifest['files'].get(name, {})
        if row.get('sha256') != checksum or row.get('file') != name:
            raise ValueError('Binding manifest checksum mismatch: ' + name)
        for encoding, suffix in [('gzip', '.gz'), ('br', '.br')]:
            representation = row.get(encoding, {})
            if representation.get('file') != name + suffix:
                raise ValueError('Missing compressed binding: ' + name)
            raw = (runtime / (name + suffix)).read_bytes()
            checked(raw, representation['sha256'], name + suffix)
            if len(raw) != representation['bytes']:
                raise ValueError('Compressed binding length mismatch: ' + name)

    for name, checksum in CONFIG['notices'].items():
        checked((runtime / NOTICE_DIRECTORY / name).read_bytes(), checksum, name)
    if (runtime / NOTICE_DIRECTORY / 'NOTICE.md').read_text(encoding='utf-8') != provenance_notice():
        raise ValueError('Binding provenance notice mismatch')
    allowed_python = set(CONFIG['files']) | {'adapter.py', 'cft_preprocessing.py', 'cft_cairo_renderer.py'}
    actual_python = {p.relative_to(runtime).as_posix() for p in runtime.rglob('*.py')}
    if actual_python != allowed_python:
        raise ValueError('Unexpected Python source in product runtime')
    # The only native-library stand-ins needed by CFT are the three above.
    if any((runtime / name).exists() for name in ['orjson', 'gramps', 'gi/repository/GLib.py']):
        raise ValueError('Unneeded replacement module in product')
