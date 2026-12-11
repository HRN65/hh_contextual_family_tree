"""python -I -m unittest discover -s tests/runtime -v"""
import gzip
import ast
import hashlib
import importlib
import json
import re
from pathlib import Path
import subprocess
import sys
import unittest

ROOT = Path(__file__).resolve().parents[2]
RUNTIME = ROOT / 'resources/runtime'
sys.path[:0] = [str(ROOT / 'resources/python'), str(RUNTIME), str(ROOT / 'tests/reference')]
adapter = importlib.import_module('adapter')
reference = importlib.import_module('compare')


class RuntimeTest(unittest.TestCase):
    def test_original_legend_labels_are_extractable(self):
        tree = ast.parse((RUNTIME / 'cft_cairo_renderer.py').read_text(encoding='utf-8'))
        required = set()
        for node in tree.body:
            if ((isinstance(node, ast.FunctionDef) and node.name == 'paint_legend')
                    or (isinstance(node, ast.Assign) and any(
                        isinstance(target, ast.Name) and target.id == 'LEGEND_STATES' for target in node.targets))):
                required.update(call.args[0].value for call in ast.walk(node)
                                if isinstance(call, ast.Call) and isinstance(call.func, ast.Name)
                                and call.func.id == '_' and call.args and isinstance(call.args[0], ast.Constant))
        source = (ROOT / 'src/Presentation/RendererMessages.php').read_text(encoding='utf-8')
        literal = set(re.findall(r"I18N::translate\('([^']*)'\)", source))
        literal.update(re.findall(r"I18N::translateContext\('[^']*',\s*'([^']*)'\)", source))
        self.assertTrue(required)
        # These four labels deliberately come from the version-specific core API, not the POT.
        self.assertEqual(required - literal, {'Male', 'Female', 'Other', 'Unknown'})

    def test_pins_and_every_representation(self):
        manifest = json.loads((RUNTIME / 'manifest.json').read_text(encoding='utf-8'))
        self.assertEqual(manifest['pyodide'], '314.0.8')
        self.assertEqual(manifest['cft_commit'], reference.PINNED_COMMIT)
        self.assertFalse(manifest['renderer_ready'])
        self.assertFalse((RUNTIME / 'cairo').exists())
        self.assertFalse((RUNTIME / 'gi').exists())
        self.assertEqual((RUNTIME / 'adapter.py').read_bytes(),
                         (ROOT / 'resources/python/adapter.py').read_text(encoding='utf-8').encode())
        self.assertEqual((RUNTIME / 'cft-worker.js').read_bytes(),
                         (ROOT / 'resources/js/cft-worker.js').read_text(encoding='utf-8').encode())
        for name, row in manifest['files'].items():
            raw = (RUNTIME / name).read_bytes()
            self.assertEqual(hashlib.sha256(raw).hexdigest(), row['sha256'])
            self.assertEqual(len(raw), row['bytes'])
            if 'gzip' in row:
                encoded = (RUNTIME / (name + '.gz')).read_bytes()
                self.assertEqual(gzip.decompress(encoded), raw)
                self.assertEqual(hashlib.sha256(encoded).hexdigest(), row['gzip']['sha256'])
        # Node's built-in Brotli decoder keeps this check dependency-free in CI.
        result = subprocess.check_output(['node', '-e',
            "const fs=require('node:fs'),z=require('node:zlib'),c=require('node:crypto'),p=process.argv[1];"
            "const m=JSON.parse(fs.readFileSync(p+'/manifest.json'));"
            "for(const [n,r] of Object.entries(m.files)){if(!r.br)continue;"
            "const b=fs.readFileSync(p+'/'+n+'.br');"
            "if(c.createHash('sha256').update(b).digest('hex')!==r.br.sha256)throw Error(n);"
            "if(c.createHash('sha256').update(z.brotliDecompressSync(b)).digest('hex')!==r.sha256)throw Error(n);}"
            "process.stdout.write('Brotli verified');", str(RUNTIME)])
        self.assertEqual(result.decode(), 'Brotli verified')

    def test_adapter_preserves_both_golden_outputs(self):
        for name in ['sample', 'cft-test']:
            with self.subTest(name=name):
                document = json.loads((ROOT / f'tests/reference/fixtures/{name}-people.json').read_text(encoding='utf-8'))
                rows, others = adapter.prepare(document)
                for row in rows:
                    for field in ['focus_child_id', 'focus_child_name', 'focus_child_name_parts']:
                        row.pop(field, None)
                expected = json.loads((ROOT / f'tests/reference/expected/{name}-rows.json').read_text(encoding='utf-8'))
                self.assertEqual(reference.to_json(rows), expected['rows'])
                self.assertEqual(reference.to_json(others), expected['others'])

    def test_focus_metadata_uses_existing_person_and_original_geometry(self):
        document = json.loads((ROOT / 'tests/reference/fixtures/cft-test-people.json').read_text(encoding='utf-8'))
        rows, _ = adapter.prepare(document)
        self.assertEqual(rows[0]['focus_child_id'], 'I_ROOT')
        self.assertEqual(rows[0]['focus_child_name'], document['people']['I_ROOT']['name'])


if __name__ == '__main__':
    unittest.main()
