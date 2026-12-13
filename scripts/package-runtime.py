"""Package the pinned local runtime and reviewed GPL Cairo/Pango stand-ins.

python scripts/package-runtime.py [--offline]
Downloads are cached under build/runtime-downloads and verified before use.
Requires Python >=3.10 and Node (built-in Brotli encoder), no Python dependencies.
"""
import argparse
import base64
import gzip
import hashlib
import io
import json
from pathlib import Path
import subprocess
import tarfile
import urllib.request

from runtime_bindings import CONFIG, NOTICE_DIRECTORY, checked, provenance_notice, verify

ROOT = Path(__file__).resolve().parent.parent
PIN = 'c1772e83b9c87a153642bf16578404f9af9fcf07'
VERSION = '314.0.8'
INTEGRITY = '74Wq1kXOC+CCEzAfxuRAO701nAcCMLjf8NrwvWpu8S41dVMXwXmLQ05dYB+F4e46AdnGo0oq7YHSVUpHsoarLQ=='
FILES = {
    'pyodide.mjs': 'application/javascript',
    'pyodide.asm.mjs': 'application/javascript',
    'pyodide.asm.wasm': 'application/wasm',
    'python_stdlib.zip': 'application/zip',
    'pyodide-lock.json': 'application/json',
}
args = argparse.ArgumentParser()
args.add_argument('--offline', action='store_true')
options = args.parse_args()
cache = ROOT / 'build/runtime-downloads'
cache.mkdir(parents=True, exist_ok=True)
destination = ROOT / 'resources/runtime'
destination.mkdir(parents=True, exist_ok=True)


def download(name, url):
    path = cache / name
    if not path.exists():
        if options.offline:
            raise SystemExit('Missing cached download: ' + name)
        with urllib.request.urlopen(url, timeout=60) as response:
            path.write_bytes(response.read())
    return path.read_bytes()


archive = download('pyodide-' + VERSION + '.tgz',
                   'https://registry.npmjs.org/pyodide/-/pyodide-' + VERSION + '.tgz')
assert base64.b64encode(hashlib.sha512(archive).digest()).decode() == INTEGRITY, 'npm integrity mismatch'
tar = tarfile.open(fileobj=io.BytesIO(archive), mode='r:gz')
assets = {}


def asset(name, raw, mime):
    path = destination / name
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_bytes(raw)
    row = {'file': name, 'mime': mime, 'bytes': len(raw), 'sha256': hashlib.sha256(raw).hexdigest()}
    # Keep both encodings deterministic for a fixed Node/zlib toolchain.
    if len(raw) >= 1024:
        gz = bytearray(gzip.compress(raw, compresslevel=9, mtime=0))
        gz[9] = 255
        path.with_name(path.name + '.gz').write_bytes(gz)
        subprocess.run(['node', '-e',
                        "const fs=require('node:fs'),z=require('node:zlib');"
                        "fs.writeFileSync(process.argv[2],z.brotliCompressSync(fs.readFileSync(process.argv[1]),"
                        "{params:{[z.constants.BROTLI_PARAM_QUALITY]:11}}));",
                        str(path), str(path) + '.br'], check=True)
        for encoding, extension in [('gzip', '.gz'), ('br', '.br')]:
            compressed = Path(str(path) + extension).read_bytes()
            row[encoding] = {'file': name + extension, 'bytes': len(compressed),
                             'sha256': hashlib.sha256(compressed).hexdigest()}
    assets[name] = row


for name, mime in FILES.items():
    asset(name, tar.extractfile('package/' + name).read(), mime)
for name, expected in {
    'cft_preprocessing.py': '2fdfe648357aff93192562fb6b348e3cc984f9424ba781a25d5cd547c32bf133',
    'cft_cairo_renderer.py': '7781ce70e6dd3400a8b72c16da3a22d7229d69b4f3d71e130334691b8efe93a6',
}.items():
    raw = download(f'{PIN}-{name}', f'https://raw.githubusercontent.com/jlmborges/ContextualFamilyTrees/{PIN}/source/CFTGramplet/{name}')
    assert hashlib.sha256(raw).hexdigest() == expected, 'Original CFT checksum mismatch'
    asset(name, raw, 'text/plain; charset=utf-8')
# Copy the reviewed upstream files byte-for-byte, with compressed alternatives.
for name, checksum in CONFIG['files'].items():
    url = ('https://raw.githubusercontent.com/' + CONFIG['repository'] + '/' + CONFIG['commit']
           + '/' + CONFIG['source_directory'] + '/' + name)
    raw = download(CONFIG['commit'] + '-' + name.replace('/', '-'), url)
    asset(name, checked(raw, checksum, name), 'text/plain; charset=utf-8')
asset('adapter.py', (ROOT / 'resources/python/adapter.py').read_text(encoding='utf-8').encode(), 'text/plain; charset=utf-8')
asset('cft-worker.js', (ROOT / 'resources/js/cft-worker.js').read_text(encoding='utf-8').encode(), 'application/javascript')
notices = destination / 'licenses'
notices.mkdir(exist_ok=True)
for name, url in {
    'Pyodide-MPL-2.0.txt': f'https://raw.githubusercontent.com/pyodide/pyodide/{VERSION}/LICENSE',
    'Python-3.14.2.txt': 'https://raw.githubusercontent.com/python/cpython/v3.14.2/LICENSE',
    'CFT-GPL-2.0-or-later.txt': f'https://raw.githubusercontent.com/jlmborges/ContextualFamilyTrees/{PIN}/source/CFTGramplet/LICENSE',
}.items():
    (notices / name).write_bytes(download(name, url))
(notices / 'pyodide-package.json').write_bytes(tar.extractfile('package/package.json').read())
(notices / 'pyodide-README.md').write_bytes(tar.extractfile('package/README.md').read())
binding_notices = destination / NOTICE_DIRECTORY
binding_notices.mkdir(parents=True, exist_ok=True)
for name, checksum in CONFIG['notices'].items():
    url = ('https://raw.githubusercontent.com/' + CONFIG['repository'] + '/' + CONFIG['commit']
           + '/' + CONFIG['source_directory'] + '/' + name)
    raw = download(CONFIG['commit'] + '-' + name, url)
    (binding_notices / name).write_bytes(checked(raw, checksum, name))
(binding_notices / 'NOTICE.md').write_text(provenance_notice(), encoding='utf-8', newline='\n')
fingerprint = hashlib.sha256(json.dumps(assets, sort_keys=True).encode()).hexdigest()[:20]
manifest = {'schema': 'cft-runtime/1', 'version': fingerprint, 'pyodide': VERSION,
            'npm_integrity': 'sha512-' + INTEGRITY, 'cft_commit': PIN,
            'renderer_ready': True, 'renderer_bindings': CONFIG, 'files': assets}
verify(destination, manifest)
(destination / 'manifest.json').write_text(json.dumps(manifest, indent=2) + '\n', encoding='utf-8', newline='\n')
print(json.dumps({'version': fingerprint, 'raw_bytes': sum(a['bytes'] for a in assets.values()),
                  'gzip_bytes': sum(a.get('gzip', a)['bytes'] for a in assets.values()),
                  'brotli_bytes': sum(a.get('br', a)['bytes'] for a in assets.values()),
                  'renderer_ready': True}))
