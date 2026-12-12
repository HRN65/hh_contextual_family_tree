# Bundled runtime sources

- Pyodide **314.0.8**, official npm package, MPL-2.0.
  Source: <https://github.com/pyodide/pyodide/tree/314.0.8>.
  Package metadata, its README and the full license are in `licenses/`.
  The distribution's Python standard library is Python **3.14.2**; its license
  and incorporated notices are also in `licenses/Python-3.14.2.txt`.
- Original CFT preprocessing/renderer: © José Luís Cabral de Moura Borges,
  GPL-2.0-or-later, commit `c1772e83b9c87a153642bf16578404f9af9fcf07`.
  Source: <https://github.com/jlmborges/ContextualFamilyTrees>.
  The files are unchanged; their SHA-256 values are pinned in `manifest.json`
  and `scripts/package-runtime.py`. Full GPL text in `licenses/`.
- `adapter.py` and `cft-worker.js`: © 2026 Hermann Hartenthaler, GPL-3.0-or-later.
  Their editable sources live in `resources/python/` and `resources/js/`.

No Gramps-Connect Cairo/Pango replacement modules are distributed in this
directory. The GPL-3.0-or-later license for `scripts/pyodide-stubs/` was
published at Gramps Connect commit `8a6d010a46b314e69bd339dc548243e654f37462`
and verified on 12 December 2026. `renderer_ready` remains false until the
packaging/activation (#49) and runtime/security acceptance (#50) are completed.
Real weak-device measurements are tracked in #51.

Regenerate files with `python scripts/package-runtime.py`. It checks the npm
SHA-512 integrity and original CFT SHA-256 values, and creates gzip/Brotli
variants without a runtime Composer dependency. Only the listed base runtime
is bundled; no optional Pyodide wheels are downloaded by this integration.
