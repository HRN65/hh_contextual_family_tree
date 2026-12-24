"""webtrees PeopleMap adapter; original compute/paint modules remain unchanged.

Copyright (C) 2026 Hermann Hartenthaler, GPL-3.0-or-later.
Family-order adapter semantics: CFT 1.0.0, upstream 874dbbf513e51b382c01f23f9340b36065e62b79.
No Gramps-Connect code or replacement implementation is included here.
"""
from contextlib import contextmanager
from dataclasses import asdict, replace
import math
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


def align_generations(renderer, rows, layout, generations, reference_year):
    """Give every generation one calendar origin and return its axis segment.

    Only the vertical slot positions change. Box heights, widths and the years
    per height remain those of the original layout. Bands never overlap, so
    each segment can use the same axis line.
    """
    height = layout.box_height
    unit = .9 * height / layout.max_age
    strip, gap = .10 * height, .22 * height
    slots = [[] for _ in range(generations)]
    seen = set()
    for row, position in zip(rows[:2 ** generations - 1], layout.positions):
        key = renderer.couple_key(row)
        if key and key not in seen:
            seen.add(key)
            slots[position.generation].append((row, position))
    offsets, bases, segments = {}, [], []
    base = layout.positions[0].y - .4 * height
    top = None
    for generation, members in enumerate(slots):
        dated, undated = [], []
        for row, position in members:
            sides = [(renderer.number(row, 'nasc_' + side), renderer.number(row, 'last_' + side))
                     for side in ('h', 'm') if row.get('id_' + side)]
            spans = [(birth, end) for birth, end in sides if birth is not None and end is not None]
            ends = [end for _, end in sides if end is not None]
            bounds = renderer.person_box_bounds(row, replace(position, y=.4 * height), layout, reference_year)
            entry = (row, position, max(ends, default=reference_year), spans, bounds)
            (dated if spans else undated).append(entry)
        origin = max((entry[2] for entry in dated), default=reference_year)
        low, high = 0., 0.
        for row, position, end, _, bounds in dated:
            offset = offsets[position.row] = (origin - end) * unit
            low = min(low, offset - strip)
            high = max([high] + [offset + upper for _, upper in bounds])
        for row, position, _, _, bounds in undated:
            # Without dates there is no calendar position: centre the box in its band.
            size = max((upper for _, upper in bounds), default=0.)
            offset = offsets[position.row] = max(0., (high - size) / 2) if dated else 0.
            low, high = min(low, offset - strip), max(high, offset + size)
        if top is not None:
            base = top + gap - low
        bases.append(base)
        top = base + high
        if dated:
            first = min(birth for entry in dated for birth, _ in entry[3])
            segments.append((base, origin, first))
    bases.append(top + gap + strip)
    positions = tuple(replace(position, y=bases[position.generation] + offsets.get(position.row, 0.) + .4 * height)
                      for position in layout.positions)
    return replace(layout, positions=positions), segments, unit


def draw_time_axis(p, segments, unit, left, right, width):
    """Draw each generation's labelled segment on both sides, joined by faint guide lines."""
    pixel = p.h * unit
    size = 9 * p.options['font_factor']
    line = size * p.scale * 1.5
    major = next((step for step in (20, 50, 100) if step * pixel >= 1.6 * line), 200)
    minor = {20: 10, 50: 10, 100: 20}.get(major, 50)
    cr = p.cr
    for base, origin, first in segments:
        level = lambda year: base + (origin - year) * unit
        start, end = math.floor(first / minor) * minor, math.ceil(origin / minor) * minor
        for year in range(int(start), int(end) + 1, minor):
            if not first <= year <= origin:
                continue
            y = level(year)
            labelled = year % major == 0
            if labelled:
                cr.new_path()
                cr.move_to(*p.xy(left, y))
                cr.line_to(*p.xy(right, y))
                p.color('#94a3b8', .45)
                cr.set_line_width(p.stroke_width(.6))
                cr.stroke()
                p.text(left - .35 * width, y, str(year), size, align='right')
                p.text(right + .35 * width, y, str(year), size, align='left')
            tick = (.25 if labelled else .12) * width
            p.line([(left - tick, y), (left, y)], lw=.7)
            p.line([(right, y), (right + tick, y)], lw=.7)
        for x in (left, right):
            p.line([(x, level(origin)), (x, level(first))], lw=1.1)


@contextmanager
def calendar_axis(renderer, enabled):
    """Scope the optional axis to one drawing; the original source stays unchanged."""
    if not enabled:
        yield
        return
    names = ('layout_for', 'tree_horizontal_factor', 'couple')
    original = {name: getattr(renderer, name) for name in names}
    state = {'segments': [], 'unit': 1., 'left': 0., 'pending': True}
    room = .065

    def layout_for(rows, n, options=None, reference_year=None):
        layout = original['layout_for'](rows, n, options, reference_year)
        layout, state['segments'], state['unit'] = align_generations(renderer, rows, layout, n, reference_year)
        return layout

    def horizontal(rows, layout, drawn, edges):
        extent = [(layout.positions[i].x, layout.width_at(layout.positions[i].generation) / 2) for i in drawn]
        state['left'] = min(x - half for x, half in extent)
        state['right'] = max(x + half for x, half in extent)
        for edge in edges:
            low, high = renderer.cubic_x_bounds(edge.points[0], *edge.controls, edge.points[-1])
            state['left'], state['right'] = min(state['left'], low), max(state['right'], high)
        return min(original['tree_horizontal_factor'](rows, layout, drawn, edges),
                   .48 / max(.5 - state['left'] + room, state['right'] - .5 + room, .001))

    def couple(p, *args, **kwargs):
        if p is not None and state['pending']:
            state['pending'] = False
            draw_time_axis(p, state['segments'], state['unit'], state['left'] - .015, state['right'] + .015, room)
        return original['couple'](p, *args, **kwargs)

    for name, value in (('layout_for', layout_for), ('tree_horizontal_factor', horizontal), ('couple', couple)):
        setattr(renderer, name, value)
    try:
        yield
    finally:
        for name, value in original.items():
            setattr(renderer, name, value)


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
        with calendar_axis(renderer, payload['renderer'].get('options', {}).get('show_time_axis') is True):
            renderer.paint(cairo.Context(surface), 1200, 742, scene, (Pango, PangoCairo),
                           options, hit_regions=regions)
        # Use the original legend painter and glyphs; adapt only its translatable labels.
        legend = cairo.ImageSurface(cairo.FORMAT_ARGB32, 660, 760)
        original_states = renderer.LEGEND_STATES
        try:
            renderer.LEGEND_STATES = tuple((code, color, labels.get(label, label))
                                          for code, color, label in original_states)
            renderer.paint_legend(cairo.Context(legend), 660, 760, (Pango, PangoCairo),
                                  options)
        finally:
            renderer.LEGEND_STATES = original_states
    return {'svg': surface.to_svg(), 'legend_svg': legend.to_svg(),
            'regions': [asdict(region) for region in regions
                        if not document['people'].get(region.person_id, {}).get('private', False)]}
