"""Build a complete installable ZIP, with a top-level module directory.

python scripts/package-module.py [--output path.zip]
Does not enable the renderer or include test fixtures/development dependencies.
"""
import argparse
import json
from pathlib import Path
import zipfile

from runtime_bindings import verify

parser = argparse.ArgumentParser()
parser.add_argument('--output', type=Path)
args = parser.parse_args()
root = Path(__file__).resolve().parent.parent
manifest = json.loads((root / 'resources/runtime/manifest.json').read_text(encoding='utf-8'))
verify(root / 'resources/runtime', manifest)
if manifest.get('renderer_ready') is not True:
    raise SystemExit('Regular development package requires the accepted renderer')
files = [root / name for name in ['module.php', 'autoload.php', 'latest-version.txt', 'LICENSE', 'composer.json', 'README.md', 'CHANGELOG.md']]
for directory in ['src', 'resources']:
    files.extend(p for p in (root / directory).rglob('*')
                 if p.is_file() and '__pycache__' not in p.parts and p.suffix != '.pyc')
target = args.output or root / 'build/hh_contextual_family_tree-test.zip'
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
                  'renderer_ready': manifest['renderer_ready']}))
