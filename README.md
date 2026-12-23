# 🌳 **webtrees** module for Contextual Family Tree (hh_contextual_family_tree)

[![Version](https://img.shields.io/github/v/release/hartenthaler/hh_contextual_family_tree?label=version)](https://github.com/hartenthaler/hh_contextual_family_tree/releases/latest)
![Downloads](https://img.shields.io/github/downloads/hartenthaler/hh_contextual_family_tree/total?label=downloads)
[![License: GPL v3](https://img.shields.io/badge/License-GPL%20v3-blue.svg)](https://www.gnu.org/licenses/gpl-3.0.html)

![webtrees major version](https://img.shields.io/badge/webtrees-v2.2.x-green)
![webtrees major version](https://img.shields.io/badge/webtrees-v2.3.0--dev-green)
![PHP version](https://img.shields.io/badge/PHP-%E2%89%A58.2-blue)

This [webtrees](https://www.webtrees.net/) custom module adds an interactive
**Contextual family tree** chart. It shows ancestors as couples in their family
context: lifespans, unions, children, early deaths, missing dates and pedigree collapse.

The visualization is the work of **José Luís Cabral de Moura Borges**. This module
runs his original CFT calculation and SVG drawing code in the browser, adapted to
webtrees data, permissions and privacy rules. [English user guide](docs/help.md) ·
[Deutsche Anleitung](docs/help-de.md).

## 📚 Contents

* [Purpose](#-purpose)
* [Scope](#-scope)
* [Main features](#-main-features)
* [Configuration and use](#-configuration-and-use)
* [Architecture](#-architecture)
* [Screenshots](#-screenshots)
* [Requirements](#-requirements)
* [Installation](#-installation)
* [Upgrade](#-upgrade)
* [Translation](#-translation)
* [Credits](#-credits)
* [Support](#-support)
* [Troubleshooting](#-troubleshooting)
* [License](#-license)
* [Planned extensions](#-planned-extensions)

## 🎯 Purpose

An ordinary ancestor chart emphasizes descent. CFT adds the context in which
ancestors lived: how long people lived, which unions were recorded, how many
children belonged to each family and which children died young. Repeated
ancestors remain recognizable across different branches.

Research reference: Borges, J. (2019), *A contextual family tree visualization
design*, Information Visualization 18(4), 439–454.
[DOI: 10.1177/1473871619845095](https://doi.org/10.1177/1473871619845095).

## 🔎 Scope

The chart focuses on biological ancestor families and their children. Recorded
adoptive or foster parent assignments do not silently become biological ancestry.
The original CFT design and its drawing conventions are preserved. Missing dates
can be estimated for layout; such estimates do not change the stored genealogy.

webtrees controls access to the tree, module, people, names, families, links and
facts. The tree's **Show private relationships** preference controls anonymous
private-child glyphs: enabled means neutral, non-interactive placeholders without
identifying information; disabled means those children are omitted. Protected
ancestors stop the corresponding ancestry branch.

The browser remembers the legend's open/closed state in local storage; personal
chart preferences are saved in the webtrees user profile. Genealogical chart data
stays in memory. Users can save exports themselves.
Optional notices for `hh_legal_notice` describe this preference and the protection
measures. CFT has no dependency on that module or `hh_privacy_assistant`.
[Privacy integration and notice text](docs/privacy-integration.md).

## 💡 Main features

* Entry from the Charts menu, an individual-box menu or a family-page button.
* Person search and selection of the root family, including unions of both partners.
* Family choices follow the recorded family order, with both partner names and
  the marriage year when visible. Children retain their recorded order even without birth dates.
* One to six ancestor generations above the root couple; the root couple is additional.
* Disproven parent–child links are excluded from biological ancestry; challenged
  links remain included with a notice in the person popup.
* A focus-child indication when the selected person's family of origin is the root.
* Lifespan boxes, child glyphs, repeated ancestors and the original explanatory legend.
* Recorded ages at death support child glyphs when birth dates are missing;
  deceased children remain visible even without a known birth or age.
* Recorded call names from `_RUFNAME` or webtrees' star notation; no stars in displayed names.
* Configurable name-word limits and box widths, with administrator defaults and personal preferences.
* Male, female, other (`SEX X`) and unknown, using the core's localized labels.
* Person popups with visible events, configurable PLAC, local _LOC and optional GOV hierarchies,
  family context and links to ordinary webtrees pages. Administrators set defaults;
  signed-in users can choose their own place sources and PLAC format.
  Source and time reference remain visible; GOV is loaded only when opening a popup.
* Click for details, double-click to change the root, zoom, fit and full screen.
  Drag from anywhere in the diagram to pan, by mouse or touch.
* While details are open, every occurrence of the selected person is highlighted, which
  makes ancestors with several partners easy to spot.
* A compact person tab loads on opening, shows two ancestor generations and offers
  the same person popups. Person navigation keeps the CFT tab active; the full-chart
  link preserves the selected root family.
* Back/forward navigation and reuse of the browser runtime between root changes.
* SVG export, PNG at 1×/2×/4×, optional legend and a one-page browser print/PDF view.
* View-local annotations with configurable position, width and font size, included
  in exports and print; no profile, URL or browser-storage persistence.
* English, German, Dutch and Norwegian interface, with standard terminology supplied by webtrees itself.

## ⚙️ Configuration and use

**Administrators** install and enable the module and configure access through the
ordinary webtrees module and chart administration. Tree privacy preferences apply
to the chart; there is no separate permission system. The module configuration sets
chart defaults, four module colors and visibility of the family-page button.

**Users** choose a person, a family and the number of ancestor generations. For
someone without a complete union, an accessible biological family of origin can
be used, with the person marked as focus child. Selecting another union updates
the family list to the unions of that couple's two partners.

Signed-in users open the gear dialog to save personal display preferences or
restore administrator defaults; guests use administrator defaults. Numeric values
are bounded, and display choices cannot relax privacy rules. [Settings](docs/settings.md).

Place sources distinguish recorded `PLAC`, local `_LOC` data and GOV, each with an
event-date or today view where applicable. GOV requires an enabled GOV4Webtrees module
and an explicit GOV identifier; local place display remains available without it.
[Place sources, dates and fallbacks](docs/places.md).

Open the legend to interpret missing-date markings and child glyphs. Use the
export menu for SVG, PNG or Print; the browser can offer PDF through its print
interface. See the [English](docs/help.md) or [German](docs/help-de.md) guide for
keyboard controls, examples, privacy behavior and troubleshooting.

## 🧩 Architecture

PHP reads only the permitted webtrees data and supplies it to a local Pyodide
module worker. The unchanged CFT 1.0.0 calculation and renderer create the SVG;
JavaScript supplies webtrees controls, safe interaction and export around it.
The runtime, original sources and GPL-approved Cairo/Pango stand-ins are bundled
locally. There is no CDN requirement and no runtime Composer installation.
Genealogy remains in memory, without persistent browser storage.

The package is about **18.5 MB**, or **26.3 MB** installed, including gzip/Brotli
alternatives. A first local runtime transfer was about **5.51 MB**; a warm cache
avoids downloading the runtime again. Timing depends on the device and data.
[Runtime details and measurements](docs/runtime-integration.md) ·
[Original-source pins and notices](docs/upstream.md).

## 🖼️ Screenshots

Example using entirely fictional genealogy and the original CFT 0.9.3 renderer:

![Contextual family tree with lifespans and child glyphs](docs/images/cft-093-pyodide.png)

## ✅ Requirements

* webtrees 2.2.x or 2.3.0-dev and the PHP version required by that webtrees release.
  The module's own syntax supports PHP 8.2 or later.
* A browser supporting WebAssembly and module workers, such as a current version
  of Google Chrome, Microsoft Edge, Mozilla Firefox or Safari.
* A site policy allowing same-origin scripts/workers and WebAssembly compilation.

The module applies the webtrees security policy without enabling arbitrary
scripts or loading third-party images. Blocked runtime startup produces a
retryable message.

## 📦 Installation

1. Obtain the complete module package or source folder from this repository.
2. Place the folder **hh_contextual_family_tree** in **modules_v4**.
3. Include `src/`, `resources/` with its complete `runtime/` directory, `module.php`,
   `autoload.php`, `latest-version.txt`, `LICENSE`, `composer.json` and `README.md`.
4. Enable the module and its chart access in webtrees administration.
5. Open **Charts → Contextual family tree** for an accessible person.

Do not upload `build/`, `tests/`, `node_modules/` or development dependencies.
Do not install additional stand-ins or edit the runtime manifest by hand.

## 🔄 Upgrade

Replace the complete module folder, including runtime assets and translations.
Avoid mixing files from different versions. Reopen or reload the chart after an
upgrade; runtime assets use versioned URLs. Genealogical records are not changed.
[Change log](CHANGELOG.md).

## 🌐 Translation

English is the source language. Thanks to our translators:

| Language | Translator |
|---|---|
| German | [Hermann Hartenthaler](https://github.com/hartenthaler) |
| Dutch | [TheDutchJewel](https://github.com/TheDutchJewel) |
| Norwegian Bokmål | HRN |
| Norwegian Nynorsk | HRN |

Contributions are welcome by pull request or e-mail. Edit `resources/lang/*.po`
using `default.pot` as the template; the module loads compiled `.mo` files only.
Standard webtrees terms use the core translations.
[Translation workflow](docs/translations.md).

## 🙏 Credits

* **José Luís Cabral de Moura Borges**, University of Porto, for the CFT design,
  research paper, original Gramps implementation and support for this adaptation,
  including the family-order improvements and adjustable box widths in CFT 1.0.0.
  [Original project](https://github.com/jlmborges/ContextualFamilyTrees) ·
  [Project website](https://pages.up.pt/~up211706/cft/contextual-family-tree.html).
* **Doug Blank** for demonstrating unchanged CFT rendering in Gramps Connect,
  the browser Cairo/Pango stand-ins, the technical exchange and publishing those
  stand-ins under GPL-3.0-or-later so they can be used in this GPL module.
  [Doug's explanation](https://github.com/dsblank/gramps-connect/blob/main/blog/posts/2026-12-06-contextual-family-trees.md) ·
  [License contribution, PR #176](https://github.com/dsblank/gramps-connect/pull/176).
* **Brian McCullough**, acknowledged by the original CFT project for Gramps
  integration, packaging, internationalization and documentation.
* **Przemek Wiech (PeWu)**, for two interaction ideas from his CFT plugin for Topola
  Studio: keeping the selected person highlighted and dragging the diagram from
  anywhere, including persons.
  [CFT plugin](https://github.com/PeWu/contextual-family-tree-oaks) ·
  [Topola Studio](https://github.com/PeWu/topola-studio).
* **Richard Cissée**, for GOV4Webtrees and its reusable GOV hierarchy API;
  the optional place integration adapts its lookup under GPL-3.0-or-later.
* The webtrees, Pyodide and Python contributors for the underlying platforms.

Maintained for webtrees by Hermann Hartenthaler. The
[upstream fork](https://github.com/hartenthaler/ContextualFamilyTrees) is retained
for comparison and possible contributions to the original project.

## ❓ Support

Report bugs or suggestions in the [module issues](https://github.com/hartenthaler/hh_contextual_family_tree/issues).
Include webtrees/module/browser versions and an anonymized example where possible.
General webtrees help is available in the [webtrees forum](https://www.webtrees.net/index.php/forum).
User documentation: [English](docs/help.md) · [Deutsch](docs/help-de.md).
[Technical documentation and tests](docs/testing.md) · [Project plan](docs/roadmap.md).

## 🛠️ Troubleshooting

If the chart cannot start, read the code in square brackets after the message,
for example **[pyodide-load]**, and include it in your bug report.

Administrators can open the module settings and click **Check runtime** in the
same browser. The check lists HTTP status, Content-Type, Content-Encoding and
decoded size for the main runtime files, then starts Python without family data.
An absent encoding header is shown as `—`; an explicitly empty header as `""`.

| Code | Area to check |
| --- | --- |
| `worker` | Worker script availability, JavaScript MIME type and worker CSP |
| `wasm` | Browser WebAssembly support and the worker's WebAssembly CSP permission |
| `pyodide-import` | `pyodide.mjs` availability and JavaScript MIME type |
| `pyodide-load` | WebAssembly/standard-library downloads and their response headers |
| `sources` | The named local Python file and its HTTP status |
| `python-init` / `python-draw` | Python initialization or chart computation; report the exception type |

Hosting proxies can cause failures through incorrect MIME types, an empty
Content-Encoding header, or compression that does not match that header. For
uncompressed responses the module omits Content-Encoding; gzip/Brotli responses
declare their actual encoding. The browser console records one `[CFT]` diagnostic
per reported runtime failure. Python exception messages and tracebacks are omitted
because they may contain genealogy. [Diagnostic details](docs/runtime-diagnostics.md).

## 📄 License

This module uses **GPL-3.0-or-later**, the standard webtrees license.
Copyright © 2026 Hermann Hartenthaler. See [LICENSE](LICENSE).

The original CFT code is © 2019–2026 José Luís Cabral de Moura Borges and remains
**GPL-2.0-or-later**. Its original files and notices are retained unchanged.

Doug Blank's `scripts/pyodide-stubs/` directory was published under
**GPL-3.0-or-later** with its own LICENSE, README and SPDX headers in
[commit 8a6d010](https://github.com/dsblank/gramps-connect/commit/8a6d010a46b314e69bd339dc548243e654f37462).
This module includes only the unchanged Cairo, Pango and PangoCairo stand-ins
from that approved source, with their notices in
[resources/runtime/licenses/gramps-connect](resources/runtime/licenses/gramps-connect).
This is a license for that directory; the remaining Gramps Connect application
stays AGPL and is not included here.

The bundled multilingual country-code lookup is derived from world_countries
via GVExport and hh_extended_family, under **CC BY-SA 4.0**.
[Country data provenance and license](resources/data/README.md).

Pyodide is MPL-2.0; Python and its bundled components retain their own licenses.
[Bundled-source and license inventory](resources/runtime/NOTICE.md).

## 🧭 Planned extensions

The agreed **Phase 3 discussion topics** with the CFT author are optional views
for adoptive/foster families and an optional time axis. Large-tree
performance is also tracked. These are coordinated directions for further work,
not already implemented features or an agreement on their final visual design.
