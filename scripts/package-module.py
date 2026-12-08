"""Build a complete development ZIP, with a top-level module directory.

python scripts/package-module.py
Does not enable the renderer or include test fixtures/development dependencies.
"""
import json
from pathlib import Path
import zipfile

root = Path(__file__).resolve().parent.parent
manifest = json.loads((root / 'resources/runtime/manifest.json').read_text(encoding='utf-8'))
if manifest['renderer_ready'] or (root / 'resources/runtime/cairo').exists() or (root / 'resources/runtime/gi').exists():
    raise SystemExit('Product package must not include unapproved replacement modules')
files = [root / name for name in ['module.php', 'autoload.php', 'latest-version.txt', 'LICENSE', 'composer.json', 'README.md']]
for directory in ['src', 'resources']:
    files.extend(p for p in (root / directory).rglob('*')
                 if p.is_file() and '__pycache__' not in p.parts and p.suffix != '.pyc')
target = root / 'build/hh_contextual_family_tree-test.zip'
target.parent.mkdir(exist_ok=True)
with zipfile.ZipFile(target, 'w', compression=zipfile.ZIP_DEFLATED, compresslevel=9) as archive:
    for path in sorted(files):
        info = zipfile.ZipInfo('hh_contextual_family_tree/' + path.relative_to(root).as_posix(),
                               date_time=(2026, 12, 8, 0, 0, 0))
        info.compress_type = zipfile.ZIP_DEFLATED
        info.external_attr = 0o100644 << 16
        archive.writestr(info, path.read_bytes(), compresslevel=9)
print(json.dumps({'zip': str(target), 'zip_bytes': target.stat().st_size,
                  'installed_bytes': sum(p.stat().st_size for p in files), 'files': len(files),
                  'renderer_ready': False}))
