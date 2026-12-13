"""Prepare isolated copies of the packaged GPL bindings for renderer contract tests.

python tests/prepare-svg-contract.py [--bindings /existing/test-bindings]
"""
import argparse
import ast
import hashlib
import json
from pathlib import Path
import urllib.request

root = Path(__file__).resolve().parents[1]
parser = argparse.ArgumentParser()
parser.add_argument('--bindings', type=Path)
args = parser.parse_args()
contract = json.loads((root / 'tests/runtime/svg-contract.json').read_text(encoding='utf-8'))
manifest = json.loads((root / 'resources/runtime/manifest.json').read_text(encoding='utf-8'))
assert manifest['cft_commit'] == contract['cft_commit'], 'Review SVG contract for changed CFT pin'
assert manifest['pyodide'] == contract['pyodide'], 'Review SVG contract for changed Pyodide'
for name, checksum in contract['original_files'].items():
    assert hashlib.sha256((root / 'resources/runtime' / name).read_bytes()).hexdigest() == checksum, name
output = root / 'build/svg-contract'
output.mkdir(parents=True, exist_ok=True)
for name, checksum in contract['binding_files'].items():
    target = output / 'bindings' / name
    if args.bindings:
        raw = (args.bindings / name).read_bytes()
    elif (root / 'resources/runtime' / name).is_file():
        raw = (root / 'resources/runtime' / name).read_bytes()
    else:
        url = ('https://raw.githubusercontent.com/' + contract['binding_repository'] + '/'
               + contract['binding_commit'] + '/scripts/pyodide-stubs/' + name)
        with urllib.request.urlopen(url, timeout=30) as response:
            raw = response.read()
    if hashlib.sha256(raw).hexdigest() != checksum:
        raise SystemExit('SVG binding checksum changed; review required: ' + name)
    target.parent.mkdir(parents=True, exist_ok=True)
    target.write_bytes(raw)
source = ast.parse((root / 'resources/runtime/cft_cairo_renderer.py').read_text(encoding='utf-8'))
def value(name):
    return next(ast.literal_eval(n.value) for n in source.body if isinstance(n, ast.Assign)
                and any(isinstance(t, ast.Name) and t.id == name for t in n.targets))
defaults, ranges = value('DEFAULT_OPTIONS'), value('OPTION_RANGES')
assert sorted(defaults) == contract['options'], 'SVG option inventory changed'
assert {k:list(v) for k,v in ranges.items()} == contract['ranges'], 'SVG option bounds changed'
profiles = [{'name':'default', 'options':{}}]
for key, default in defaults.items():
    if isinstance(default, bool):
        profiles += [{'name':key+'='+str(v), 'options':{key:v}} for v in [False, True]]
for key, bounds in ranges.items():
    profiles += [{'name':key+'='+edge, 'options':{key:v}} for edge,v in zip(['min','max'],bounds)]
profiles += [{'name':'all-min','options':{k:v[0] for k,v in ranges.items()}},
             {'name':'all-max','options':{k:v[1] for k,v in ranges.items()}},
             {'name':'annotation','options':{'annotation':'<b> & "Stern*" / العربية — Пример'}},
             {'name':'palette-0','options':{'use_gramps_colors':True}},
             {'name':'palette-1','options':{'use_gramps_colors':True}}]
(output / 'profiles.json').write_text(json.dumps(profiles), encoding='utf-8')
print('Verified original and binding pins; prepared',len(profiles),'profiles. No product files changed.')
