"""Install pinned AGPL replacement modules ONLY into a marked build test installation.

python tests/install-test-renderer.py build/test-core build/spike-pyodide/vendor/stubs
This is not a product packaging command. Never changes the repository runtime payload.
"""
import hashlib
import json
from pathlib import Path
import sys

root = Path(__file__).resolve().parent.parent
core = Path(sys.argv[1]).resolve()
source = Path(sys.argv[2]).resolve()
if root / 'build' not in core.parents or not (core / '.cft-test-install').is_file():
    raise SystemExit('Only marked disposable installations within this repository build/ are allowed')
runtime = core / 'modules_v4/hh_contextual_family_tree/resources/runtime'
manifest = json.loads((runtime / 'manifest.json').read_text(encoding='utf-8'))
for name, checksum in {
    'cairo/__init__.py': '4a5d2cc788e3a4205e54f338b18deaabc538f6a09857a8b02752d2d6d34120c1',
    'gi/repository/Pango.py': '9182724b133e056d006e92a3b33af27e38aae2c9ac32e60ca5070dbc4151d880',
    'gi/repository/PangoCairo.py': 'cb232ca59e48d82132f18efeb35ae14338c2857befa2497269f8f0bac92a4ae5',
}.items():
    raw = (source / name).read_bytes()
    assert hashlib.sha256(raw).hexdigest() == checksum, 'Pinned test-only replacement checksum mismatch'
    target = runtime / name
    target.parent.mkdir(parents=True, exist_ok=True)
    target.write_bytes(raw)
    manifest['files'][name] = {'file': name, 'mime': 'text/plain; charset=utf-8',
                               'bytes': len(raw), 'sha256': checksum}
manifest['renderer_ready'] = True
manifest['test_only_replacements'] = 'dsblank/gramps-connect d78435630b0d255d2c4e299cfd26dbd2a900b479, AGPL-3.0'
manifest['version'] = hashlib.sha256(json.dumps(manifest['files'], sort_keys=True).encode()).hexdigest()[:20]
(runtime / 'manifest.json').write_text(json.dumps(manifest, indent=2)+'\n', encoding='utf-8', newline='\n')
print('TEST ONLY: replacement modules installed in', runtime)
