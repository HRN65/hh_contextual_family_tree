"""Optional native Cairo/Pango comparison, using the current pinned renderer.

Run with native Python/Cairo/Pango (e.g. the isolated Gramps Python host).
CFT_NATIVE_BINDINGS optionally supplies the existing test-only native binding directory.
GRAMPS_ROOT optionally supplies the native DLL directories on Windows.
No core, installed Gramps files or original CFT sources are modified.
"""
import json
import os
from pathlib import Path
import runpy
import sys
from dataclasses import asdict

ROOT = Path(__file__).resolve().parents[1]
handles = []
if os.name == 'nt' and os.environ.get('GRAMPS_ROOT'):
    for directory in [Path(os.environ['GRAMPS_ROOT']), Path(os.environ['GRAMPS_ROOT']) / 'lib']:
        handles.append(os.add_dll_directory(str(directory)))
if os.environ.get('CFT_NATIVE_BINDINGS'):
    sys.path.insert(0, os.environ['CFT_NATIVE_BINDINGS'])
sys.path[:0] = [str(ROOT / 'resources/runtime'), str(ROOT / 'resources/python')]
import cairo
import gi
gi.require_version('Pango', '1.0')
gi.require_version('PangoCairo', '1.0')
gi.require_version('Gtk', '3.0')
from gi.repository import Pango, PangoCairo
import cft_cairo_renderer as renderer
from adapter import prepare

manifest = json.loads((ROOT / 'resources/runtime/manifest.json').read_text(encoding='utf-8'))
output = ROOT / 'build/native-renderer' / manifest['cft_commit']
output.mkdir(parents=True, exist_ok=True)
measurement = runpy.run_path(str(ROOT / 'tests/runtime/measure_text.py'))['measurements']
for fixture in ['sample-people', 'cft-test-people', 'dense-six']:
    source = ROOT / ('build/spike-pyodide/inputs/dense-six.json' if fixture == 'dense-six'
                     else 'tests/reference/fixtures/' + fixture + '.json')
    for generations in ([6] if fixture == 'dense-six' else [2, 6]):
        document = json.loads(source.read_text(encoding='utf-8'))
        document['generations'] = generations + 2
        rows, others = prepare(document)
        scene = {'couples': rows, 'other_marriages': others, 'visible_generations': generations + 1,
                 'reference_year': document['reference_year'], 'tree_name': 'Synthetic runtime reference'}
        options = renderer.visual_options({'font_family': 'sans-serif'})
        image = cairo.ImageSurface(cairo.FORMAT_ARGB32, 1200, 742)
        regions = []
        measurement.clear()
        renderer.paint(cairo.Context(image), 1200, 742, scene, (Pango, PangoCairo), options, hit_regions=regions)
        image.write_to_png(str(output / f'{fixture}-{generations}.png'))
        result = {'regions': [asdict(r) for r in regions], 'measurements': list(measurement)}
        (output / f'{fixture}-{generations}.json').write_text(json.dumps(result), encoding='utf-8')
        print(f'{fixture}/{generations}: native rendering and ink bounds written', flush=True)
