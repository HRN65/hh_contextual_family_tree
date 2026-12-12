# Contextual Family Tree for webtrees

![Status](https://img.shields.io/badge/status-in%20development-orange)
[![License: GPL v3](https://img.shields.io/badge/License-GPL%20v3-blue.svg)](https://www.gnu.org/licenses/gpl-3.0.html)

![webtrees major version](https://img.shields.io/badge/webtrees-v2.2.x-green)
![webtrees major version](https://img.shields.io/badge/webtrees-v2.3.x-green)
![PHP version](https://img.shields.io/badge/PHP-%E2%89%A58.2-blue)

A webtrees module based on the Contextual Family Tree (CFT) design
by **José Luís Cabral de Moura Borges**, author of the Gramps CFT gramplet.

**Status: project foundation, version 0.1.0 (unreleased).** The module currently registers
in the webtrees module system and supplies metadata and German/English texts.
The server-side date and family reader now supplies a privacy-checked PeopleMap.
The chart menu and options page are available. A separate data endpoint supplies
privacy-checked PeopleMap, person/family details and places. The local Pyodide/worker integration is prepared, but the distributable module
still cannot draw the diagram: the GPL-approved bindings have not yet been packaged and enabled (#49).
Person details, view controls, the original legend and SVG/PNG export are
implemented against the original SVG; runtime acceptance remains tracked in #50
and weak-device measurements in #51.

## Purpose

Show ancestor couples in their family context: lifespans, marriages, children,
child mortality, pedigree collapse and missing information. Entry points are
the Charts menu, individual-box menus and a family-page button that preserves
the selected family. An individual-page tab is planned for a later phase.

## Development

- [Requirements and agreed decisions](docs/requirements.md)
- [Architecture and implementation plan](docs/architecture.md)
- [Project issues and phase plan](docs/roadmap.md)
- [Lessons from huhwt-wtlin and GVExport](docs/reference-modules.md)
- [Gramps Connect and the chosen Pyodide architecture](docs/gramps-connect-analysis.md)
- [Porting notes and Python/PHP differences](docs/porting-notes.md)
- [Testing strategy](docs/testing.md)
- [Runtime integration, installation and current limits](docs/runtime-integration.md)
- [English/German translation workflow](docs/translations.md)
- [Person details, navigation and view controls](docs/interaction.md)
- [Legend, SVG/PNG export and printing](docs/legend-export.md)
- [Family-page entry and compatibility](docs/family-page-entry.md)
- [Date, tree-reader and privacy contract](docs/tree-reader.md)
- [Chart-data endpoint and response contract](docs/chart-data.md)
- [Upstream coordination](docs/coordination.md)
- [Original source and pinned reference](docs/upstream.md)

For development, copy this directory to `webtrees/modules_v4/hh_contextual_family_tree`.
The foundation supports webtrees 2.2 and 2.3 and PHP 8.2 or later, subject to the
requirements of the installed webtrees version. The options page is available; the diagram is not yet enabled in the regular package.
No additional Composer installation is needed inside the module.

Phase 0 supplies the [synthetic test tree](tests/fixtures/README.md), real-core
integration checks, PHPStan level 8, PHPUnit and the pinned Python reference
harness. See the [testing guide](docs/testing.md) for commands, verified versions
and the Gramps import compatibility note. The runtime foundation (#37) is complete;
its remaining acceptance tasks are tracked separately in #49–#51.

Run `php tests/module.php /path/to/webtrees-with-vendor` against each supported
webtrees version. Regenerate translations with
`php scripts/update-translations.php /path/to/gettext/bin`.

## Runtime packaging and test installation

The module bundles Pyodide 314.0.8 and the pinned original CFT sources, locally,
with gzip/Brotli alternatives (E-8). The current development ZIP is about **18.3 MB**,
or **25.8 MB** installed. Runtime representations total 13.67 MB uncompressed,
6.37 MB gzip or 5.50 MB Brotli. A complete isolated render test transferred about
5.54 MB cold (including test-only bindings), and 0 runtime bytes with a warm cache.
See the [measurements and limitations](docs/runtime-integration.md).

**The regular package does not display a diagram yet.** The Gramps-Connect
Cairo/Pango replacements now have a published GPL-3.0-or-later license, verified
from [Doug Blank’s PR #176](https://github.com/dsblank/gramps-connect/pull/176).
Their inclusion and activation remain in [#49](https://github.com/hartenthaler/hh_contextual_family_tree/issues/49),
worker/CSP and startup acceptance in [#50](https://github.com/hartenthaler/hh_contextual_family_tree/issues/50),
and real weak-device measurements in [#51](https://github.com/hartenthaler/hh_contextual_family_tree/issues/51).
Full rendering has only been tested in isolated
local installations with fictional data and separate test-only bindings.

Upload the complete `hh_contextual_family_tree` folder to `modules_v4/`, including
`src/`, `resources/` (with `runtime/`), `module.php`, `autoload.php`,
`latest-version.txt`, `LICENSE`, `composer.json` and this README.
Do not upload `build/`, `tests/`, `node_modules/` or development dependencies.
`python scripts/package-module.py` builds a complete development ZIP; it is not
a published release. Selecting two ancestor generations means two levels above
the root family, which is shown in addition.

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
