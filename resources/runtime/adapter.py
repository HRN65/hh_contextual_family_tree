"""webtrees PeopleMap adapter; original compute/paint modules remain unchanged.

Copyright (C) 2026 Hermann Hartenthaler, GPL-3.0-or-later.
Family-order adapter semantics: CFT 1.0.0, upstream 874dbbf513e51b382c01f23f9340b36065e62b79.
No Gramps-Connect code or replacement implementation is included here.
"""
from contextlib import contextmanager
from dataclasses import asdict
import re
import sys
import types
from cft_preprocessing import CFTDate, compute


def recorded_age_status(value, infant_age, minor_age):
    """Use only unambiguous recorded ages, without manufacturing a birth date."""
    if not isinstance(value, str) or len(value) > 32:
        return None
    value = value.strip().upper()
    keywords = {'STILLBORN': (0, 0), 'INFANT': (0, 1), 'CHILD': (0, 8)}
    if value in keywords:
        lower, upper = keywords[value]
    else:
        match = re.fullmatch(r'([<>]?)\s*(?:(\d{1,3})Y\s*)?(?:(\d{1,3})M\s*)?'
                             r'(?:(\d{1,3})W\s*)?(?:(\d{1,3})D)?', value)
        if not match or not any(part is not None for part in match.groups()[1:]):
            return None
        relation, y, m, w, d = match.groups()
        years, months, weeks, days = (int(part or 0) for part in (y, m, w, d))
        # Day-based ages use conservative leap/common-year bounds. A bare 4y
        # denotes completed years: [4,5), not an exact fourth birthday.
        lower = years + months / 12 + (weeks * 7 + days) / 366
        upper = years + months / 12 + (weeks * 7 + days) / 365
        precision = (1 / 365 if d is not None else 7 / 365 if w is not None
                     else 1 / 12 if m is not None else 1)
        if relation == '<':
            lower, upper = 0, upper
        elif relation == '>':
            upper = float('inf')
        else:
            upper += precision
    if upper <= infant_age:
        return 'i'
    if lower >= infant_age and upper <= minor_age:
        return 'm'
    if lower >= minor_age:
        return 's'
    return None


def prepare(document, *, infant_age=5, minor_age=18, max_age=95):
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
        if 'families' in raw:
            person['families'] = [dict(family,
                date=CFTDate(**family['date']) if family.get('date') else None,
                split=CFTDate(**family['split']) if family.get('split') else None,
                child_order_by_parents={(order['father'], order['mother']): order['children']
                    for order in family.get('child_order_by_parents', [])})
                for family in raw['families']]
        people[key] = person
    root = document['root']
    rows, others = compute(people, root['h'], root['m'], document['generations'],
                           reference_year=document['reference_year'], infant_age=infant_age, minor_age=minor_age,
                           max_age=max_age, root_family_handle=document.get('selection', {}).get('selected'))
    for row in rows:
        statuses = list(row.get('status') or '')
        for index, person_id in enumerate(row.get('child_ids', [])):
            raw = document['people'][person_id]
            if raw.get('birth') is None and statuses[index] in ('i', 'm', 's', 'n'):
                status = recorded_age_status(raw.get('death_age'), infant_age, minor_age)
                if status is not None:
                    statuses[index] = status
        if row.get('status') is not None:
            row['status'] = ''.join(statuses)
    focus = document.get('selection', {}).get('focus')
    if rows and focus and focus in rows[0].get('child_ids', []):
        rows[0]['focus_child_id'] = focus
        rows[0]['focus_child_name'] = people[focus]['name']
        rows[0]['focus_child_name_parts'] = people[focus].get('name_parts')
    return rows, others


@contextmanager
def module_palette(colors):
    """Use the original Gramps palette path, scoped to this one draw request."""
    if not isinstance(colors, dict):
        yield
        return
    name = 'gramps.gen.config'
    previous = sys.modules.get(name)
    provider = types.ModuleType(name)
    values = {f'colors.{sex}-alive': [colors.get(f'{sex}_color')] * 2
              for sex in ('male', 'female', 'other', 'unknown')}
    values['colors.scheme'] = 0
    provider.config = types.SimpleNamespace(get=lambda key: values[key])
    sys.modules[name] = provider
    try:
        yield
    finally:
        if previous is None:
            sys.modules.pop(name, None)
        else:
            sys.modules[name] = previous


def draw(payload, labels):
    # Uses the packaged, pinned GPL Cairo/Pango stand-ins.
    import cairo
    from gi.repository import Pango, PangoCairo
    import cft_cairo_renderer as renderer
    document = payload['people_map']
    options = renderer.visual_options({**payload['renderer'].get('options', {}), 'font_family': 'sans-serif'})
    rows, others = prepare(document, max_age=options['max_age'])
    renderer._ = lambda message: labels.get(message, message)
    scene = {'couples': rows, 'other_marriages': others,
             'visible_generations': payload['renderer']['visible_generations'],
             'reference_year': document['reference_year'], 'tree_name': payload.get('tree_name', '')}
    surface = cairo.ImageSurface(cairo.FORMAT_ARGB32, 1200, 742)
    regions = []
    with module_palette(payload['renderer'].get('palette')):
        renderer.paint(cairo.Context(surface), 1200, 742, scene, (Pango, PangoCairo),
                       options, hit_regions=regions)
        # Use the original legend painter and glyphs; adapt only its translatable labels.
        legend = cairo.ImageSurface(cairo.FORMAT_ARGB32, 660, 760)
        original_states = renderer.LEGEND_STATES
        try:
            renderer.LEGEND_STATES = tuple((code, color, f'{code}: {labels.get(label, label)}')
                                          for code, color, label in original_states)
            renderer.paint_legend(cairo.Context(legend), 660, 760, (Pango, PangoCairo),
                                  options)
        finally:
            renderer.LEGEND_STATES = original_states
    return {'svg': surface.to_svg(), 'legend_svg': legend.to_svg(),
            'regions': [asdict(region) for region in regions
                        if not document['people'].get(region.person_id, {}).get('private', False)]}
