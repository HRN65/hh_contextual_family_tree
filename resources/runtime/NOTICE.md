# Bundled runtime sources

- Pyodide **314.0.8**, official npm package, MPL-2.0.
  Source: <https://github.com/pyodide/pyodide/tree/314.0.8>.
  Package metadata, its README and the full license are in `licenses/`.
  The distribution's Python standard library is Python **3.14.2**; its license
  and incorporated notices are also in `licenses/Python-3.14.2.txt`.
- Original CFT preprocessing/renderer: © José Luís Cabral de Moura Borges,
  GPL-2.0-or-later, commit `c31170180e39a8dad9c0ac0f92847e2b61d234c5`.
  Source: <https://github.com/jlmborges/ContextualFamilyTrees>.
  The files are unchanged; their SHA-256 values are pinned in `manifest.json`
  and `scripts/package-runtime.py`. Full GPL text in `licenses/`.
- `adapter.py` and `cft-worker.js`: © 2026 Hermann Hartenthaler, GPL-3.0-or-later.
  Their editable sources live in `resources/python/` and `resources/js/`.

No Gramps-Connect Cairo/Pango replacement modules are distributed in this
directory. `renderer_ready` is deliberately false pending the published
additional GPL license and upstream browser-security review.

Regenerate files with `python scripts/package-runtime.py`. It checks the npm
SHA-512 integrity and original CFT SHA-256 values, and creates gzip/Brotli
variants without a runtime Composer dependency. Only the listed base runtime
is bundled; no optional Pyodide wheels are downloaded by this integration.
