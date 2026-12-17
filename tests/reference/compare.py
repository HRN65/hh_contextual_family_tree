#!/usr/bin/env python3
# Copyright (C) 2026 Hermann Hartenthaler
# SPDX-License-Identifier: GPL-3.0-or-later
"""Reference harness for the CFT preprocessing port (issue #4, CFT-04).

The original ``compute()`` from jlmborges/ContextualFamilyTrees is loaded
directly from a checkout of the upstream repository at a pinned commit. It
has no dependency on Gramps or GTK, so the harness needs only the Python
standard library.

Commands
--------
verify    Check that the upstream checkout contains the pinned file.
run       Run the original compute() on a PeopleMap and write cft-rows JSON.
compare   Run compute() on a PeopleMap and compare with rows produced by PHP.
diff      Compare two cft-rows files without running Python.

Exit codes: 0 = equal / ok, 1 = differences, 2 = usage or input error.
"""
from __future__ import annotations

import argparse
import hashlib
import importlib.util
import json
import math
import os
import sys
from dataclasses import asdict, is_dataclass
from pathlib import Path

PINNED_COMMIT = '874dbbf513e51b382c01f23f9340b36065e62b79'
PINNED_FILE = 'source/CFTGramplet/cft_preprocessing.py'
PINNED_SHA256 = 'ea46d8e0ffc6b5c2e5111c163834d52315f3195640823f1ab9050ffab9a908ad'

PEOPLE_SCHEMA = 'cft-people-map/1'
ROWS_SCHEMA = 'cft-rows/1'
FLOAT_TOLERANCE = 1e-9
PARAM_NAMES = ('max_age', 'avg_age', 'wed_age', 'minor_age', 'infant_age')
# tests/reference -> tests -> module -> webtrees-modules -> Codex; the fork lives next to webtrees-modules.
DEFAULT_UPSTREAM = Path(__file__).resolve().parents[4] / 'ContextualFamilyTrees'


class InputError(Exception):
    """Invalid command-line input or JSON document."""


# Upstream loading.
def upstream_file(upstream: Path) -> Path:
    path = upstream / PINNED_FILE
    if not path.is_file():
        raise InputError(f'{path} not found; pass --upstream or set CFT_UPSTREAM.')
    return path


def verify(upstream: Path, allow_unpinned: bool = False) -> str:
    """Return the file hash; raise unless it matches the pinned commit."""
    digest = hashlib.sha256(upstream_file(upstream).read_bytes()).hexdigest()
    if digest != PINNED_SHA256 and not allow_unpinned:
        raise InputError(
            f'{PINNED_FILE} differs from the pinned commit {PINNED_COMMIT[:7]} '
            f'(sha256 {digest}). Check out the pinned commit or use --allow-unpinned '
            'to evaluate a newer upstream state deliberately.')
    return digest


def load_upstream(upstream: Path, allow_unpinned: bool = False):
    verify(upstream, allow_unpinned)
    spec = importlib.util.spec_from_file_location('cft_preprocessing_upstream', upstream_file(upstream))
    module = importlib.util.module_from_spec(spec)
    sys.modules[spec.name] = module  # dataclasses need the module to be registered
    spec.loader.exec_module(module)
    return module


# PeopleMap decoding (JSON -> structure expected by compute()).
def read_json(path: Path) -> dict:
    try:
        return json.loads(path.read_text(encoding='utf-8'))
    except (OSError, json.JSONDecodeError) as error:
        raise InputError(f'{path}: {error}') from error


def decode_date(cft, value, where):
    if value is None:
        return None
    if not isinstance(value, dict) or not isinstance(value.get('year'), int):
        raise InputError(f'{where}: date needs an integer "year"')
    unknown = set(value) - {'year', 'month', 'day', 'end_year', 'qualifier', 'sort_value'}
    if unknown:
        raise InputError(f'{where}: unknown date keys {sorted(unknown)}')
    if value.get('qualifier', 'exact') not in ('exact', 'before', 'after', 'range', 'estimated'):
        raise InputError(f'{where}: invalid qualifier {value.get("qualifier")!r}')
    return cft.CFTDate(year=value['year'], month=value.get('month', 0), day=value.get('day', 0),
                       end_year=value.get('end_year'), qualifier=value.get('qualifier', 'exact'),
                       sort_value=value.get('sort_value', 0))


def decode_people(cft, document: dict) -> dict:
    if document.get('schema') != PEOPLE_SCHEMA:
        raise InputError(f'expected schema {PEOPLE_SCHEMA!r}, found {document.get("schema")!r}')
    people = {}
    for key, raw in document.get('people', {}).items():
        where = f'people.{key}'
        if raw.get('id') != key:
            raise InputError(f'{where}: "id" must equal the map key')
        p = dict(raw)
        p.setdefault('father', '')
        p.setdefault('mother', '')
        p.setdefault('alive', 'Y')
        p.setdefault('sex', 'U')
        p.setdefault('has_biological_descendants', False)
        p['birth'] = decode_date(cft, raw.get('birth'), where + '.birth')
        p['death'] = decode_date(cft, raw.get('death'), where + '.death')
        p['life_events'] = tuple(decode_date(cft, d, f'{where}.life_events[{i}]')
                                 for i, d in enumerate(raw.get('life_events', [])))
        p['biological_parent_pairs'] = tuple(tuple(pair) for pair in raw.get('biological_parent_pairs', []))
        if p.get('name_parts') is not None:
            names = p['name_parts']
            if len(names) not in (3, 4):
                raise InputError(f'{where}.name_parts: expected three or four components')
            first, surname, parts = names[:3]
            p['name_parts'] = (first, surname, tuple(tuple(x) for x in parts))
            if len(names) == 4:
                p['name_parts'] += (names[3],)
        marriages = []
        for i, m in enumerate(raw.get('marriages', [])):
            if m.get('status') not in ('M', 'D', 'A', 'O'):
                raise InputError(f'{where}.marriages[{i}]: invalid status {m.get("status")!r}')
            marriages.append({'spouse': m['spouse'], 'status': m['status'],
                              'date': decode_date(cft, m.get('date'), f'{where}.marriages[{i}].date'),
                              'split': decode_date(cft, m.get('split'), f'{where}.marriages[{i}].split')})
        p['marriages'] = marriages
        if 'families' in raw:
            p['families'] = [dict(family,
                date=decode_date(cft, family.get('date'), where + '.families.date'),
                split=decode_date(cft, family.get('split'), where + '.families.split'),
                child_order_by_parents={(order['father'], order['mother']): tuple(order['children'])
                    for order in family.get('child_order_by_parents', [])})
                for family in raw['families']]
        people[key] = p
    return people


def compute_rows(cft, document: dict) -> dict:
    root = document.get('root') or {}
    params = document.get('params') or {}
    unknown = set(params) - set(PARAM_NAMES)
    if unknown:
        raise InputError(f'unknown params {sorted(unknown)}')
    if not isinstance(document.get('reference_year'), int):
        raise InputError('"reference_year" is required for reproducible results')
    rows, others = cft.compute(decode_people(cft, document), root.get('h'), root.get('m'),
                               generations=document.get('generations', 4),
                               reference_year=document['reference_year'],
                               root_family_handle=document.get('selection', {}).get('selected'), **params)
    return {'schema': ROWS_SCHEMA, 'upstream_commit': PINNED_COMMIT,
            'rows': to_json(rows), 'others': to_json(others)}


def to_json(value):
    """Plain JSON values; dates become dicts, tuples become lists."""
    if is_dataclass(value):
        return {k: to_json(v) for k, v in asdict(value).items()}
    if isinstance(value, dict):
        return {k: to_json(v) for k, v in value.items()}
    if isinstance(value, (list, tuple)):
        return [to_json(v) for v in value]
    return value


# Comparison.
def differences(expected, actual, path='$', out=None):
    """Collect field-level differences. Integers and floats compare numerically."""
    out = [] if out is None else out
    numbers = (int, float)
    if isinstance(expected, bool) or isinstance(actual, bool):
        if expected is not actual:
            out.append((path, expected, actual))
    elif isinstance(expected, numbers) and isinstance(actual, numbers):
        if not math.isclose(expected, actual, rel_tol=0, abs_tol=FLOAT_TOLERANCE):
            out.append((path, expected, actual))
    elif isinstance(expected, dict) and isinstance(actual, dict):
        for key in sorted(set(expected) | set(actual)):
            if key not in actual:
                out.append((f'{path}.{key}', expected[key], '<missing>'))
            elif key not in expected:
                out.append((f'{path}.{key}', '<missing>', actual[key]))
            else:
                differences(expected[key], actual[key], f'{path}.{key}', out)
    elif isinstance(expected, list) and isinstance(actual, list):
        if len(expected) != len(actual):
            out.append((f'{path}.length', len(expected), len(actual)))
        for i, (e, a) in enumerate(zip(expected, actual)):
            differences(e, a, f'{path}[{i}]', out)
    elif expected != actual or type(expected) is not type(actual):
        out.append((path, expected, actual))
    return out


def compare_documents(expected: dict, actual: dict):
    for name, doc in (('expected', expected), ('actual', actual)):
        if doc.get('schema') != ROWS_SCHEMA:
            raise InputError(f'{name}: expected schema {ROWS_SCHEMA!r}, found {doc.get("schema")!r}')
    return differences({'rows': expected['rows'], 'others': expected['others']},
                       {'rows': actual['rows'], 'others': actual['others']})


def report(diffs, limit: int) -> int:
    if not diffs:
        print('OK: no differences.')
        return 0
    print(f'{len(diffs)} difference(s):')
    for path, e, a in diffs[:limit]:
        print(f'  {path}: expected {json.dumps(e, ensure_ascii=False)}, actual {json.dumps(a, ensure_ascii=False)}')
    if len(diffs) > limit:
        print(f'  … {len(diffs) - limit} more (use --limit)')
    return 1


def write_json(document: dict, target: str | None):
    text = json.dumps(document, ensure_ascii=False, indent=1, sort_keys=True) + '\n'
    if target in (None, '-'):
        sys.stdout.write(text)
    else:
        Path(target).write_text(text, encoding='utf-8')


def main(argv=None) -> int:
    parser = argparse.ArgumentParser(description=__doc__.split('\n\n')[0])
    parser.add_argument('--upstream', type=Path,
                        default=Path(os.environ.get('CFT_UPSTREAM', DEFAULT_UPSTREAM)),
                        help='checkout of jlmborges/ContextualFamilyTrees (default: $CFT_UPSTREAM or ../ContextualFamilyTrees next to webtrees-modules)')
    parser.add_argument('--allow-unpinned', action='store_true',
                        help='accept an upstream file that differs from the pinned commit')
    sub = parser.add_subparsers(dest='command', required=True)
    sub.add_parser('verify')
    run = sub.add_parser('run')
    run.add_argument('people', type=Path)
    run.add_argument('-o', '--output', default='-')
    cmp = sub.add_parser('compare')
    cmp.add_argument('people', type=Path)
    cmp.add_argument('actual', type=Path, help='cft-rows JSON written by the PHP Preprocessor')
    cmp.add_argument('--limit', type=int, default=50)
    dif = sub.add_parser('diff')
    dif.add_argument('expected', type=Path)
    dif.add_argument('actual', type=Path)
    dif.add_argument('--limit', type=int, default=50)
    args = parser.parse_args(argv)
    try:
        if args.command == 'verify':
            print(f'OK: {PINNED_FILE} matches {PINNED_COMMIT[:7]} '
                  f'(sha256 {verify(args.upstream, args.allow_unpinned)[:12]}…).')
            return 0
        if args.command == 'diff':
            return report(compare_documents(read_json(args.expected), read_json(args.actual)), args.limit)
        cft = load_upstream(args.upstream, args.allow_unpinned)
        expected = compute_rows(cft, read_json(args.people))
        if args.command == 'run':
            write_json(expected, args.output)
            return 0
        return report(compare_documents(expected, read_json(args.actual)), args.limit)
    except InputError as error:
        print(f'error: {error}', file=sys.stderr)
        return 2


if __name__ == '__main__':
    sys.exit(main())
