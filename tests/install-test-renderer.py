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
contract = json.loads((root / 'tests/runtime/svg-contract.json').read_text(encoding='utf-8'))
for name, checksum in contract['binding_files'].items():
    raw = (source / name).read_bytes()
    assert hashlib.sha256(raw).hexdigest() == checksum, 'Pinned test-only replacement checksum mismatch'
    target = runtime / name
    target.parent.mkdir(parents=True, exist_ok=True)
    target.write_bytes(raw)
    manifest['files'][name] = {'file': name, 'mime': 'text/plain; charset=utf-8',
                               'bytes': len(raw), 'sha256': checksum}
manifest['renderer_ready'] = True
manifest['test_only_replacements'] = contract['binding_repository'] + ' ' + contract['binding_commit'] + ', AGPL-3.0'
manifest['version'] = hashlib.sha256(json.dumps(manifest['files'], sort_keys=True).encode()).hexdigest()[:20]
(runtime / 'manifest.json').write_text(json.dumps(manifest, indent=2)+'\n', encoding='utf-8', newline='\n')
print('TEST ONLY: replacement modules installed in', runtime)
