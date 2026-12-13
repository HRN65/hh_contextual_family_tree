"""webtrees PeopleMap adapter; original compute/paint modules remain unchanged.

Copyright (C) 2026 Hermann Hartenthaler, GPL-3.0-or-later.
No Gramps-Connect code or replacement implementation is included here.
"""
from dataclasses import asdict
from cft_preprocessing import CFTDate, compute


def prepare(document):
    people = {}
    for key, raw in document['people'].items():
        person = dict(raw)
        for field in ('birth', 'death'):
            person[field] = CFTDate(**raw[field]) if raw.get(field) else None
        person['life_events'] = [CFTDate(**value) for value in raw.get('life_events', [])]
        person['biological_parent_pairs'] = [tuple(value) for value in raw.get('biological_parent_pairs', [])]
        person['marriages'] = [dict(union,
            date=CFTDate(**union['date']) if union.get('date') else None,
            split=CFTDate(**union['split']) if union.get('split') else None)
            for union in raw.get('marriages', [])]
        people[key] = person
    root = document['root']
    rows, others = compute(people, root['h'], root['m'], document['generations'],
                           reference_year=document['reference_year'])
    focus = document.get('selection', {}).get('focus')
    if rows and focus and focus in rows[0].get('child_ids', []):
        rows[0]['focus_child_id'] = focus
        rows[0]['focus_child_name'] = people[focus]['name']
        rows[0]['focus_child_name_parts'] = people[focus].get('name_parts')
    return rows, others


def draw(payload, labels):
    # Uses the packaged, pinned GPL Cairo/Pango stand-ins.
    import cairo
    from gi.repository import Pango, PangoCairo
    import cft_cairo_renderer as renderer
    document = payload['people_map']
    rows, others = prepare(document)
    renderer._ = lambda message: labels.get(message, message)
    scene = {'couples': rows, 'other_marriages': others,
             'visible_generations': payload['renderer']['visible_generations'],
             'reference_year': document['reference_year'], 'tree_name': payload.get('tree_name', '')}
    surface = cairo.ImageSurface(cairo.FORMAT_ARGB32, 1200, 742)
    regions = []
    renderer.paint(cairo.Context(surface), 1200, 742, scene, (Pango, PangoCairo),
                   renderer.visual_options({'font_family': 'sans-serif'}), hit_regions=regions)
    # Use the original legend painter and glyphs; adapt only its translatable labels.
    legend = cairo.ImageSurface(cairo.FORMAT_ARGB32, 660, 760)
    original_states = renderer.LEGEND_STATES
    try:
        renderer.LEGEND_STATES = tuple((code, color, f'{code}: {labels.get(label, label)}')
                                      for code, color, label in original_states)
        renderer.paint_legend(cairo.Context(legend), 660, 760, (Pango, PangoCairo),
                              renderer.visual_options({'font_family': 'sans-serif'}))
    finally:
        renderer.LEGEND_STATES = original_states
    return {'svg': surface.to_svg(), 'legend_svg': legend.to_svg(),
            'regions': [asdict(region) for region in regions
                        if not document['people'].get(region.person_id, {}).get('private', False)]}
