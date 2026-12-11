"""Trusted test-only hooks. Never shipped with the module or accepted by its Worker API."""
import json
import sys
import types
import cairo
import adapter
import cft_cairo_renderer as renderer
from gi.repository import Pango, PangoCairo
_contract_options = {}
_saved_visual_options = renderer.visual_options
_saved_compute = adapter.compute

def contract_options(raw):
    global _contract_options
    _contract_options = dict(raw)

def _visual_options(raw=None):
    return _saved_visual_options({**(raw or {}), **_contract_options})

def _compute(*args, **kwargs):
    kwargs['max_age'] = _contract_options.get('max_age', 95)
    return _saved_compute(*args, **kwargs)

renderer.visual_options = _visual_options
adapter.compute = _compute
provider = types.ModuleType('gramps.gen.config')
def _setting(key):
    if key == 'colors.scheme':
        return _contract_options.get('_scheme', 0)
    return {'colors.male-alive':['#123456','#abcdef'],
            'colors.female-alive':['#654321','#fedcba'],
            'colors.other-alive':['#bbccdd','#112233'],
            'colors.unknown-alive':['#ddeeff','#445566']}[key]
provider.config = types.SimpleNamespace(get=_setting)
sys.modules['gramps.gen.config'] = provider

def contract_probe(kind):
    surface = cairo.ImageSurface(cairo.FORMAT_ARGB32, 100, 100)
    cr = cairo.Context(surface)
    if kind in ('fill-rule', 'clip-rule'):
        cr.set_fill_rule(cairo.FILL_RULE_EVEN_ODD)
        cr.rectangle(0, 0, 50, 50)
        if kind == 'fill-rule':
            cr.fill()
        else:
            cr.clip()
            cr.paint()
    elif kind == 'text-decoration':
        layout = PangoCairo.create_layout(cr)
        layout.set_markup('<u>Underline</u>', -1)
        PangoCairo.show_layout(cr, layout)
    elif kind == 'link':
        cr.tag_begin(cairo.TAG_LINK, "uri='javascript:alert(1)' title='Synthetic'")
        cr.rectangle(0, 0, 20, 20)
        cr.fill()
        cr.tag_end(cairo.TAG_LINK)
    elif kind == 'escaped-text':
        layout = PangoCairo.create_layout(cr)
        layout.set_text('<b> & "Stern*" / العربية', -1)
        PangoCairo.show_layout(cr, layout)
    elif kind == 'quoted-font':
        cr.draw_text_run([(0., 20., 'Safe')], "O'Brien", 12, 'normal', 'normal', 0, 0)
    elif kind in ('vertical-clip', 'horizontal-clip'):
        cr.rectangle(0, 0, 20 if kind == 'vertical-clip' else 60,
                     60 if kind == 'vertical-clip' else 20)
        cr.clip()
        cr.paint()
    else:
        raise ValueError('Unknown test probe')
    return json.dumps({'svg':surface.to_svg(), 'regions':[]})
