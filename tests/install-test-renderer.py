"""Enable the packaged GPL renderer ONLY in a marked disposable test installation.

python tests/install-test-renderer.py build/test-core
An optional second argument verifies a separate copy of the same approved files.
This is not a product packaging command. Never changes the repository runtime payload.
"""
import hashlib
import json
from pathlib import Path
import sys

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "scripts"))
from runtime_bindings import verify

root = Path(__file__).resolve().parent.parent
core = Path(sys.argv[1]).resolve()
source = Path(sys.argv[2]).resolve() if len(sys.argv) > 2 else None
if root / 'build' not in core.parents or not (core / '.cft-test-install').is_file():
    raise SystemExit('Only marked disposable installations within this repository build/ are allowed')
runtime = core / 'modules_v4/hh_contextual_family_tree/resources/runtime'
manifest = json.loads((runtime / 'manifest.json').read_text(encoding='utf-8'))
contract = json.loads((root / 'tests/runtime/svg-contract.json').read_text(encoding='utf-8'))
verify(runtime, manifest)
if source is not None:
    for name, checksum in contract['binding_files'].items():
        assert hashlib.sha256((source / name).read_bytes()).hexdigest() == checksum, 'GPL binding checksum mismatch'
manifest['test_activation'] = 'Disposable test installation only; production acceptance remains in #50'
manifest['renderer_ready'] = True
manifest['version'] = hashlib.sha256(json.dumps(manifest['files'], sort_keys=True).encode()).hexdigest()[:20]
(runtime / 'manifest.json').write_text(json.dumps(manifest, indent=2)+'\n', encoding='utf-8', newline='\n')
print('TEST ONLY: packaged GPL renderer enabled in', runtime)
