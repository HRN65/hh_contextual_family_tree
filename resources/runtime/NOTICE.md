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
  The adapter source lives in `resources/runtime/adapter.py`; the worker source
  lives in `resources/js/cft-worker.js` and is packaged only in its runtime location.

- Cairo/Pango stand-ins: © 2026 Doug Blank, GPL-3.0-or-later.
  Source: <https://github.com/dsblank/gramps-connect/tree/8a6d010a46b314e69bd339dc548243e654f37462/scripts/pyodide-stubs>.
  Only the unchanged `cairo/__init__.py`, `gi/repository/Pango.py` and
  `gi/repository/PangoCairo.py` are included. Their exact checksums and provenance
  are pinned in `manifest.json` and `scripts/runtime-bindings.json`.
  The original LICENSE and README and our provenance notice are in
  `licenses/gramps-connect/`. The remaining AGPL application is not included.
  Empty `gi` package initializers are created by the worker in memory.

`renderer_ready` is true after local runtime/security acceptance (#50).
The regular package uses a module worker and the locally bundled `pyodide.mjs`.
No classic-worker fallback or external runtime/CDN is used.

Regenerate with `python scripts/package-runtime.py` (or `--offline` with a full
verified download cache). The builder checks source/license hashes and generates
gzip/Brotli variants. `python scripts/package-module.py` rejects unreviewed sources,
provenance and test-activation manifests; no runtime Composer install is needed.
