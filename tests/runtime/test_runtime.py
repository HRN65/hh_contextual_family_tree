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
import shutil
import tempfile
import zipfile

ROOT = Path(__file__).resolve().parents[2]
RUNTIME = ROOT / 'resources/runtime'
sys.path[:0] = [str(ROOT / 'scripts'), str(RUNTIME), str(ROOT / 'tests/reference')]
adapter = importlib.import_module('adapter')
reference = importlib.import_module('compare')
bindings = importlib.import_module('runtime_bindings')
contents = importlib.import_module('package_contents')


class RuntimeTest(unittest.TestCase):
    def test_date_range_display_uses_bounds_and_union_midpoint(self):
        renderer = importlib.import_module('cft_cairo_renderer')
        birth = adapter.CFTDate(1800, end_year=1810, qualifier='range')
        death = adapter.CFTDate(1850, end_year=1860, qualifier='range')
        preprocessing = importlib.import_module('cft_preprocessing')
        person = dict(id='P', name='Synthetic', sex='M', father='', mother='',
                      birth=birth, death=death, alive='N')
        fields = preprocessing.person_fields(person, 'h', None, 'n', 2026, 95, 70, 25)
        self.assertEqual(renderer.year_text(fields['nasc_h'], fields['nasc_h_c']), '>1800')
        self.assertEqual(renderer.year_text(fields['last_h'], fields['last_h_c']), '<1860')
        self.assertEqual(preprocessing.marriage_year(birth), (1805, 's'))

    def test_source_order_from_real_reader_preserves_missing_dates_and_family_ticks(self):
        fixtures = ROOT / 'tests/runtime/fixtures/source-order'
        for family, before, after in [('F_ORDER_FIRST', 0, 1), ('F_ORDER_SECOND', 1, 0)]:
            document = json.loads((fixtures / (family + '.json')).read_text(encoding='utf-8'))
            rows, _ = adapter.prepare(document)
            self.assertEqual((rows[0]['family_before_h'], rows[0]['family_after_h']), (before, after))
            if family == 'F_ORDER_FIRST':
                self.assertEqual(rows[0]['child_ids'], ['I_ORDER_OLDEST', 'I_ORDER_MIDDLE', 'I_ORDER_YOUNGEST'])
                self.assertEqual(rows[0]['status'][1], 'i')
                self.assertIsNone(document['people']['I_ORDER_MIDDLE']['birth'])
                # Private existence may be shown, but receives no recorded position.
                document['people']['private-synthetic'] = dict(
                    id='private-synthetic', name='', name_parts=['', '', [], ''], sex='U', alive='U',
                    birth=None, death=None, life_events=[], father='I_ORDER_FATHER', mother='I_ORDER_MOTHER',
                    biological_parent_pairs=[['I_ORDER_FATHER', 'I_ORDER_MOTHER']], marriages=[],
                    has_biological_descendants=False, private=True)
                rows, _ = adapter.prepare(document)
                self.assertEqual(rows[0]['child_ids'][-1], 'private-synthetic')
        document = json.loads((fixtures / 'komplex.json').read_text(encoding='utf-8'))
        rows, _ = adapter.prepare(document)
        self.assertEqual((rows[0]['family_before_h'], rows[0]['family_after_h']), (0, 1))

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
        literal.update(re.findall(r"MoreI18N::xlate\('([^']*)'\)", source))
        # Original keys may intentionally map to more precise module-owned wording.
        literal.update(re.findall(r"'([^']*)'\s*=>\s*I18N::translate\(", source))
        # These four labels deliberately come from the version-specific core API, not the POT.
        self.assertEqual(required - literal, {'Male', 'Female', 'Other', 'Unknown'})

    def test_pins_and_every_representation(self):
        manifest = json.loads((RUNTIME / 'manifest.json').read_text(encoding='utf-8'))
        self.assertEqual(manifest['pyodide'], '314.0.8')
        self.assertEqual(manifest['cft_commit'], reference.PINNED_COMMIT)
        self.assertTrue(manifest['renderer_ready'])
        bindings.verify(RUNTIME, manifest)
        contract = json.loads((ROOT / 'tests/runtime/svg-contract.json').read_text(encoding='utf-8'))
        self.assertEqual(contract['binding_commit'], bindings.CONFIG['commit'])
        self.assertEqual(contract['binding_files'], bindings.CONFIG['files'])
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

    def test_packaging_rejects_unreviewed_provenance(self):
        manifest = json.loads((RUNTIME / 'manifest.json').read_text(encoding='utf-8'))
        for field in ['commit', 'license']:
            with self.subTest(field=field):
                changed = json.loads(json.dumps(manifest))
                changed['renderer_bindings'][field] = 'unreviewed'
                with self.assertRaisesRegex(ValueError, 'reviewed GPL'):
                    bindings.verify(RUNTIME, changed)
        manifest['test_only_replacements'] = 'old unapproved provenance'
        with self.assertRaisesRegex(ValueError, 'reviewed GPL'):
            bindings.verify(RUNTIME, manifest)
        with self.assertRaisesRegex(ValueError, 'checksum mismatch'):
            bindings.checked(b'changed source', next(iter(bindings.CONFIG['files'].values())), 'cairo')

    def test_binding_guard_rejects_extra_sources_and_changed_licenses(self):
        manifest = json.loads((RUNTIME / 'manifest.json').read_text(encoding='utf-8'))
        with tempfile.TemporaryDirectory() as directory:
            runtime = Path(directory)
            names = list(bindings.CONFIG['files']) + ['adapter.py', 'cft_preprocessing.py', 'cft_cairo_renderer.py']
            for name in names:
                for suffix in ['', '.gz', '.br']:
                    source = RUNTIME / (name + suffix)
                    if source.exists():
                        target = runtime / (name + suffix)
                        target.parent.mkdir(parents=True, exist_ok=True)
                        shutil.copyfile(source, target)
            shutil.copytree(RUNTIME / bindings.NOTICE_DIRECTORY, runtime / bindings.NOTICE_DIRECTORY)
            bindings.verify(runtime, manifest)
            extra = runtime / 'gi/repository/GLib.py'
            extra.write_text('# unreviewed module')
            with self.assertRaisesRegex(ValueError, 'Unexpected or missing'):
                bindings.verify(runtime, manifest)
            extra.unlink()
            (runtime / bindings.NOTICE_DIRECTORY / 'LICENSE').write_text('wrong license')
            with self.assertRaisesRegex(ValueError, 'checksum mismatch'):
                bindings.verify(runtime, manifest)

    def test_development_zip_contains_exact_approved_sources_and_notices(self):
        subprocess.run([sys.executable, str(ROOT / 'scripts/package-module.py')], check=True,
                       stdout=subprocess.DEVNULL)
        with zipfile.ZipFile(ROOT / 'build/hh_contextual_family_tree-test.zip') as archive:
            prefix = 'hh_contextual_family_tree/resources/runtime/'
            manifest = json.loads(archive.read(prefix + 'manifest.json'))
            self.assertTrue(manifest['renderer_ready'])
            self.assertNotIn('test_activation', manifest)
            for name, checksum in bindings.CONFIG['files'].items():
                self.assertEqual(hashlib.sha256(archive.read(prefix + name)).hexdigest(), checksum)
            for name, checksum in bindings.CONFIG['notices'].items():
                raw = archive.read(prefix + bindings.NOTICE_DIRECTORY + '/' + name)
                self.assertEqual(hashlib.sha256(raw).hexdigest(), checksum)
            self.assertFalse(any('__pycache__' in name or name.endswith('.pyc') for name in archive.namelist()))
            files = archive.namelist()
            self.assertNotIn('hh_contextual_family_tree/resources/python/adapter.py', files)
            self.assertNotIn('hh_contextual_family_tree/resources/js/cft-worker.js', files)
            self.assertIn('hh_contextual_family_tree/resources/js/family-page.js', files)
            self.assertIn('hh_contextual_family_tree/resources/js/cft.min.js', files)
            expected_catalogs = {'hh_contextual_family_tree/' + name
                                 for name in contents.translation_files(ROOT)}
            self.assertEqual({name for name in files if '/resources/lang/' in name}, expected_catalogs)
            self.assertEqual({name for name in files if '/resources/js/' in name}, {
                'hh_contextual_family_tree/resources/js/cft.min.js',
                'hh_contextual_family_tree/resources/js/family-page.js',
                'hh_contextual_family_tree/resources/js/runtime-check.min.js',
            })
            contents.verify_archive(ROOT / 'build/hh_contextual_family_tree-test.zip',
                                    contents.production_files(ROOT, manifest))

    def test_translation_inventory_accepts_new_languages_without_code_changes(self):
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            lang = root / 'resources/lang'
            lang.mkdir(parents=True)
            for name in ['default.pot', 'nb.po', 'nb.mo', 'nn.po', 'nn.mo',
                         'zz.po', 'zz.mo', 'zz.po~', 'notes.txt']:
                (lang / name).write_text('Synthetic packaging fixture', encoding='utf-8')
            self.assertEqual(contents.translation_files(root), {
                'resources/lang/' + name for name in
                ['default.pot', 'nb.po', 'nb.mo', 'nn.po', 'nn.mo', 'zz.po', 'zz.mo']})

    def test_release_inventory_follows_entry_references_and_rejects_unknown_zip_files(self):
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            (root / 'src').mkdir()
            (root / 'resources/views').mkdir(parents=True)
            (root / 'module.php').write_text(r'<?php return new Example\Entry();', encoding='utf-8')
            (root / 'src/Entry.php').write_text(
                "<?php\nnamespace Example;\nuse Example\\Used;\n"
                "class Entry { function show() { view('x::example'); assetUrl('js/loaded.js'); } }",
                encoding='utf-8')
            (root / 'src/Used.php').write_text('<?php\nnamespace Example;\nclass Used {}', encoding='utf-8')
            (root / 'src/Unused.php').write_text('<?php\nnamespace Example;\nclass Unused {}', encoding='utf-8')
            (root / 'resources/views/example.phtml').write_text('Visible', encoding='utf-8')
            selected = contents.loaded_files(root)
            self.assertIn('src/Entry.php', selected)
            self.assertIn('src/Used.php', selected)
            self.assertIn('resources/views/example.phtml', selected)
            self.assertIn('resources/js/loaded.js', selected)
            self.assertNotIn('src/Unused.php', selected)
            for extra in ['resources/js/cft-worker.js', 'resources/js/unreferenced.js',
                          'resources/runtime/unlisted.txt']:
                with self.subTest(extra=extra):
                    archive = root / 'invalid.zip'
                    with zipfile.ZipFile(archive, 'w') as product:
                        product.writestr('hh_contextual_family_tree/module.php', '<?php')
                        product.writestr('hh_contextual_family_tree/' + extra, 'Not loaded')
                    with self.assertRaisesRegex(ValueError, 'Unexpected archive entries'):
                        contents.verify_archive(archive, ['module.php'])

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

    def test_visible_unnamed_one_day_infants_keep_their_glyph_status(self):
        document = json.loads((ROOT / 'tests/runtime/fixtures/unnamed-infants.json').read_text(encoding='utf-8'))
        rows, _ = adapter.prepare(document)
        self.assertEqual(set(rows[0]['child_ids']), {'I52_SURNAME', 'I52_EMPTY', 'I52_ABSENT', 'I52_AGE', 'I52_DEATH_ONLY', 'I52_UNDATED'})
        self.assertEqual(rows[0]['filhos'], 6)
        self.assertEqual(rows[0]['status'], 'iiiinn')
        self.assertEqual(set(rows[0]['genero']), {'M', 'F', 'U'})

    def test_configured_maximum_age_reaches_compute_and_palette_is_scoped(self):
        from unittest.mock import patch
        document = json.loads((ROOT / 'tests/reference/fixtures/sample-people.json').read_text(encoding='utf-8'))
        with patch.object(adapter, 'compute', wraps=adapter.compute) as compute:
            adapter.prepare(document, max_age=120)
            self.assertEqual(compute.call_args.kwargs['max_age'], 120)
        previous = sys.modules.get('gramps.gen.config')
        with adapter.module_palette({'other_color':'#123456'}):
            provider = sys.modules['gramps.gen.config']
            self.assertEqual(provider.config.get('colors.other-alive'), ['#123456', '#123456'])
        self.assertIs(sys.modules.get('gramps.gen.config'), previous)

    def test_recorded_death_age_is_used_only_when_unambiguous(self):
        cases = {'1d':'i', '0y 1m 2d':'i', '11m':'i', '4y':'i', '4y 11m':'i',
                 '5y':'m', '17y':'m', '18y':'s', '80y':'s', '<1y':'i', '>20y':'s',
                 'INFANT':'i', 'STILLBORN':'i', 'CHILD':None, '>1y':None,
                 '<18y':None, '':None, 'unknown':None, '1':None, '-1d':None,
                 '<':None, '1234y':None, None:None, 1:None}
        for value, expected in cases.items():
            with self.subTest(value=value):
                self.assertEqual(adapter.recorded_age_status(value, 5, 18), expected)
        self.assertEqual(adapter.recorded_age_status('1y', 1, 18), 'm')
        self.assertEqual(adapter.recorded_age_status('12y', 5, 12), 's')

    def test_death_age_preserves_recorded_birth_and_special_child_states(self):
        document = json.loads((ROOT / 'tests/runtime/fixtures/unnamed-infants.json').read_text(encoding='utf-8'))
        child = document['people']['I52_AGE']
        child['birth'] = dict(year=1800, month=0, day=0, end_year=None, qualifier='exact', sort_value=0)
        rows, _ = adapter.prepare(document)
        self.assertEqual(rows[0]['status'][rows[0]['child_ids'].index(child['id'])], 's')
        child['birth'] = None
        child['has_biological_descendants'] = True
        rows, _ = adapter.prepare(document)
        self.assertEqual(rows[0]['status'][rows[0]['child_ids'].index(child['id'])], 'g')
        child['has_biological_descendants'] = False
        child.pop('death_age')
        rows, _ = adapter.prepare(document)
        self.assertEqual(rows[0]['status'][rows[0]['child_ids'].index(child['id'])], 'n')

    def test_anonymous_child_keeps_unknown_status_and_follows_dated_children(self):
        document = json.loads((ROOT / 'tests/reference/fixtures/sample-people.json').read_text(encoding='utf-8'))
        h, m = document['root']['h'], document['root']['m']
        document['people']['private-synthetic'] = dict(
            id='private-synthetic', name='', name_parts=['', '', [], ''], sex='U', alive='U',
            birth=None, death=None, life_events=[], father=h, mother=m,
            biological_parent_pairs=[[h, m]], marriages=[], has_biological_descendants=False, private=True)
        rows, _ = adapter.prepare(document)
        row = rows[0]
        self.assertEqual(row['child_ids'][-1], 'private-synthetic')
        self.assertEqual(row['status'][-1], 'n')

    def test_focus_metadata_uses_existing_person_and_original_geometry(self):
        document = json.loads((ROOT / 'tests/reference/fixtures/cft-test-people.json').read_text(encoding='utf-8'))
        rows, _ = adapter.prepare(document)
        self.assertEqual(rows[0]['focus_child_id'], 'I_ROOT')
        self.assertEqual(rows[0]['focus_child_name'], document['people']['I_ROOT']['name'])


class TimeAxisTest(unittest.TestCase):
    def setUp(self):
        # Use the reviewed stand-ins even where a system PyGObject is installed.
        from types import ModuleType
        from unittest.mock import patch
        gi = ModuleType('gi')
        gi.__path__ = [str(RUNTIME / 'gi')]
        self.enterContext(patch.dict(sys.modules, {'gi': gi}))
        self.renderer = importlib.import_module('cft_cairo_renderer')
        self.document = json.loads((ROOT / 'tests/reference/fixtures/sample-people.json').read_text(encoding='utf-8'))

    def render(self, **options):
        result = adapter.draw({'people_map': self.document, 'tree_name': 'Test',
                               'renderer': {'visible_generations': 3, 'options': options}}, {})
        # Clip-path identifiers are unique per drawing, not part of the image.
        result['svg'] = re.sub(r'\bc\d+_', 'c_', result['svg'])
        return result

    def test_generations_share_one_calendar_origin_without_overlap(self):
        renderer = self.renderer
        rows, _ = adapter.prepare(self.document)
        layout = renderer.layout_for(rows, 3, reference_year=2026)
        aligned, segments, unit = adapter.align_generations(renderer, rows, layout, 3, 2026)
        self.assertEqual([p.x for p in aligned.positions], [p.x for p in layout.positions])
        self.assertEqual((aligned.box_width, aligned.box_height), (layout.box_width, layout.box_height))
        checked = 0
        seen = set()
        for row, position in zip(rows[:7], aligned.positions):
            key = renderer.couple_key(row)
            if not key or key in seen:
                continue
            seen.add(key)
            base = position.y - .4 * layout.box_height
            ends = [renderer.number(row, 'last_' + side) for side in 'hm' if row.get('id_' + side)]
            births = [renderer.number(row, 'nasc_' + side) for side in 'hm' if row.get('id_' + side)]
            if not any(b is not None and e is not None for b, e in zip(births, ends)):
                continue
            end = max(value for value in ends if value is not None)
            # The box base lies exactly at its year on one of the segments.
            self.assertTrue(any(abs(start + (origin - end) * unit - base) < 1e-9
                                for start, origin, _ in segments))
            checked += 1
        self.assertGreaterEqual(checked, 4)
        for (low, origin, first), (above, _, _) in zip(segments, segments[1:]):
            self.assertGreater(above, low + (origin - first) * unit)

    def test_axis_is_scoped_to_one_drawing_and_off_by_default(self):
        plain = self.render()
        with_axis = self.render(show_time_axis=True)
        self.assertNotEqual(with_axis['svg'], plain['svg'])
        self.assertEqual(self.render(show_time_axis=False)['svg'], plain['svg'])
        self.assertEqual([region['person_id'] for region in with_axis['regions']],
                         [region['person_id'] for region in plain['regions']])

    def test_undated_tree_draws_without_axis_segments(self):
        for person in self.document['people'].values():
            person['birth'] = person['death'] = None
        self.assertIn('<svg', self.render(show_time_axis=True)['svg'])


if __name__ == '__main__':
    unittest.main()
