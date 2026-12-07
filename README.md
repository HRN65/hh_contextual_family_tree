# Contextual Family Tree for webtrees

An independent webtrees module based on the Contextual Family Tree (CFT) design
by **José Luís Cabral de Moura Borges**, author of the Gramps CFT gramplet.

**Status: project foundation, version 0.1.0 (unreleased).** The module currently registers
in the webtrees module system and supplies metadata and German/English texts.
The server-side date and family reader now supplies a privacy-checked PeopleMap.
The chart menu and options page are available. A separate data endpoint supplies
privacy-checked PeopleMap, person/family details and places. Rendering and exports
are still planned.

## Purpose

Show ancestor couples in their family context: lifespans, marriages, children,
child mortality, pedigree collapse and missing information. The planned entry
points are the Charts menu, family pages and later an individual-page tab.

## Development

- [Requirements and agreed decisions](docs/requirements.md)
- [Architecture and implementation plan](docs/architecture.md)
- [Project issues and phase plan](docs/roadmap.md)
- [Lessons from huhwt-wtlin and GVExport](docs/reference-modules.md)
- [Gramps Connect and the chosen Pyodide architecture](docs/gramps-connect-analysis.md)
- [Porting notes and Python/PHP differences](docs/porting-notes.md)
- [Testing strategy](docs/testing.md)
- [Date, tree-reader and privacy contract](docs/tree-reader.md)
- [Chart-data endpoint and response contract](docs/chart-data.md)
- [Upstream coordination](docs/coordination.md)
- [Original source and pinned reference](docs/upstream.md)

For development, copy this directory to `webtrees/modules_v4/hh_contextual_family_tree`.
The foundation supports webtrees 2.2 and 2.3 and PHP 8.2 or later, subject to the
requirements of the installed webtrees version. The options page is available; the diagram renderer is not integrated yet.
No additional Composer installation is needed inside the module.

Phase 0 supplies the [synthetic test tree](tests/fixtures/README.md), real-core
integration checks, PHPStan level 8, PHPUnit and the pinned Python reference
harness. See the [testing guide](docs/testing.md) for commands, verified versions
and the Gramps import compatibility note. The renderer is a later phase.

Run `php tests/module.php /path/to/webtrees-with-vendor` against each supported
webtrees version. Regenerate translations with
`php scripts/update-translations.php /path/to/gettext/bin`.

## Planned runtime packaging

Decision E-8 accepts bundling Pyodide in the module ZIP. Large assets will include
Brotli/gzip variants with an uncompressed fallback. Package size and compressed
cold-transfer measurements will be published here when #37 packages the runtime;
the current product contains no Pyodide or Gramps-Connect replacement modules.

## Credits and license

Original CFT: [jlmborges/ContextualFamilyTrees](https://github.com/jlmborges/ContextualFamilyTrees),
© 2019–2026 José Luís Cabral de Moura Borges, GPL-2.0-or-later.
The [fork](https://github.com/hartenthaler/ContextualFamilyTrees) preserves the
original project for reference and contributions upstream.

Research reference: Borges, J. (2019), *A contextual family tree visualization
design*, Information Visualization 18(4), 439–454.
[DOI: 10.1177/1473871619845095](https://doi.org/10.1177/1473871619845095).

The webtrees module is maintained by Hermann Hartenthaler and distributed under
GPL-3.0-or-later, the standard webtrees license. See [LICENSE](LICENSE).
Ported source files must retain their original copyright and license notices.
