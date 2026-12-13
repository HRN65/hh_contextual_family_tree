# Copyright (C) 2026 Hermann Hartenthaler
# SPDX-License-Identifier: GPL-3.0-or-later
"""Self-tests for the reference harness: python3 -I -m unittest discover -s tests/reference"""
import copy
import io
import json
import os
import sys
import unittest
from contextlib import redirect_stderr, redirect_stdout
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
import compare  # noqa: E402

UPSTREAM = Path(os.environ.get('CFT_UPSTREAM', compare.DEFAULT_UPSTREAM))
SAMPLE = HERE / 'fixtures' / 'sample-people.json'
GOLDEN = HERE / 'expected' / 'sample-rows.json'
HAVE_UPSTREAM = (UPSTREAM / compare.PINNED_FILE).is_file()


def quiet(*args):
    with redirect_stdout(io.StringIO()), redirect_stderr(io.StringIO()):
        return compare.main(list(args))


class ComparatorTest(unittest.TestCase):
    def setUp(self):
        self.golden = json.loads(GOLDEN.read_text(encoding='utf-8'))

    def test_identical_documents(self):
        self.assertEqual(compare.compare_documents(self.golden, copy.deepcopy(self.golden)), [])

    def test_integer_and_float_are_equal(self):
        actual = copy.deepcopy(self.golden)
        actual['rows'][0]['nasc_h'] = float(actual['rows'][0]['nasc_h'])
        self.assertEqual(compare.compare_documents(self.golden, actual), [])

    def test_changed_missing_and_extra_fields(self):
        actual = copy.deepcopy(self.golden)
        actual['rows'][1]['status'] = 'aimcgsn'
        del actual['rows'][0]['cas']
        actual['rows'][2]['extra'] = 1
        paths = {d[0] for d in compare.compare_documents(self.golden, actual)}
        self.assertEqual(paths, {'$.rows[1].status', '$.rows[0].cas', '$.rows[2].extra'})

    def test_bool_is_not_number(self):
        self.assertTrue(compare.differences(1, True))

    def test_none_is_not_zero(self):
        self.assertTrue(compare.differences(None, 0))

    def test_row_count(self):
        actual = copy.deepcopy(self.golden)
        actual['rows'].pop()
        self.assertIn('$.rows.length', {d[0] for d in compare.compare_documents(self.golden, actual)})

    def test_wrong_schema_is_usage_error(self):
        with self.assertRaises(compare.InputError):
            compare.compare_documents(self.golden, {'schema': 'other', 'rows': [], 'others': []})


@unittest.skipUnless(HAVE_UPSTREAM, f'upstream checkout not found at {UPSTREAM}; set CFT_UPSTREAM')
class UpstreamTest(unittest.TestCase):
    def test_verify_pinned_file(self):
        self.assertEqual(quiet('--upstream', str(UPSTREAM), 'verify'), 0)

    def test_sample_reproduces_golden(self):
        cft = compare.load_upstream(UPSTREAM)
        document = json.loads(SAMPLE.read_text(encoding='utf-8'))
        golden = json.loads(GOLDEN.read_text(encoding='utf-8'))
        self.assertEqual(compare.compare_documents(golden, compare.compute_rows(cft, document)), [])

    def test_gedcom_reader_fixture_reproduces_golden(self):
        cft = compare.load_upstream(UPSTREAM)
        document = json.loads((HERE / 'fixtures' / 'cft-test-people.json').read_text(encoding='utf-8'))
        golden = json.loads((HERE / 'expected' / 'cft-test-rows.json').read_text(encoding='utf-8'))
        self.assertEqual(compare.compare_documents(golden, compare.compute_rows(cft, document)), [])

    def test_compare_command_detects_difference(self):
        golden = json.loads(GOLDEN.read_text(encoding='utf-8'))
        golden['rows'][0]['cas'] = 1929
        broken = HERE / 'expected' / '_broken.tmp.json'
        try:
            broken.write_text(json.dumps(golden), encoding='utf-8')
            self.assertEqual(quiet('--upstream', str(UPSTREAM), 'compare', str(SAMPLE), str(broken)), 1)
            self.assertEqual(quiet('--upstream', str(UPSTREAM), 'compare', str(SAMPLE), str(GOLDEN)), 0)
        finally:
            broken.unlink(missing_ok=True)

    def test_optional_call_name_preserves_legacy_name_parts(self):
        cft = compare.load_upstream(UPSTREAM)
        document = json.loads(SAMPLE.read_text(encoding='utf-8'))
        key = next(iter(document['people']))
        parts = ['Anna Maria', 'Example', [['', 'Example', '']]]
        for names in [parts, parts + ['Maria']]:
            document['people'][key]['name_parts'] = names
            decoded = compare.decode_people(cft, document)[key]['name_parts']
            self.assertEqual(len(decoded), len(names))
            self.assertEqual(decoded[:2], tuple(parts[:2]))
            if len(names) == 4:
                self.assertEqual(decoded[3], 'Maria')

    def test_reference_year_is_required(self):
        document = json.loads(SAMPLE.read_text(encoding='utf-8'))
        del document['reference_year']
        with self.assertRaises(compare.InputError):
            compare.compute_rows(compare.load_upstream(UPSTREAM), document)

    def test_sample_covers_child_statuses(self):
        golden = json.loads(GOLDEN.read_text(encoding='utf-8'))
        codes = set(''.join(r.get('status') or '' for r in golden['rows']))
        self.assertTrue(set('agcsmin') <= codes, codes)
        keys = [(r.get('id_h'), r.get('id_m')) for r in golden['rows'] if r.get('id_h')]
        self.assertGreater(len(keys), len(set(keys)), 'pedigree collapse expected')


if __name__ == '__main__':
    unittest.main()
