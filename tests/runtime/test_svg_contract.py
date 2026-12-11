"""Negative check for the test-binding intake gate (no network or real genealogy)."""
import hashlib
import json
from pathlib import Path
import subprocess
import sys
import tempfile
import unittest

ROOT = Path(__file__).resolve().parents[2]

class SvgContractGateTest(unittest.TestCase):
    def test_changed_binding_is_rejected_without_changing_product(self):
        contract = json.loads((ROOT / 'tests/runtime/svg-contract.json').read_text(encoding='utf-8'))
        manifest = ROOT / 'resources/runtime/manifest.json'
        before = hashlib.sha256(manifest.read_bytes()).digest()
        with tempfile.TemporaryDirectory() as directory:
            source = Path(directory)
            for name in contract['binding_files']:
                file = source / name
                file.parent.mkdir(parents=True, exist_ok=True)
                file.write_bytes(b'changed replacement module')
            result = subprocess.run([sys.executable, str(ROOT / 'tests/prepare-svg-contract.py'),
                                     '--bindings', str(source)], capture_output=True, text=True)
        self.assertNotEqual(result.returncode, 0)
        self.assertIn('SVG binding checksum changed; review required:', result.stderr)
        self.assertEqual(hashlib.sha256(manifest.read_bytes()).digest(), before)
