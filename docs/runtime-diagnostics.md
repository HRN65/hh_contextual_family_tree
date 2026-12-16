# Runtime startup diagnostics (#62)

The chart preserves its existing user-facing messages and appends a fixed phase
code on startup failure. Accepted codes are `worker`, `wasm`, `pyodide-import`,
`pyodide-load`, `sources`, `python-init` and `python-draw`. A reporter can copy the
code without using developer tools. Unknown codes are never reflected as text.

The Worker announces each startup step and returns only `{id, type, phase, name,
detail}` on failure. Source-fetch details contain the fixed asset name and HTTP
status. Runtime import/load/Wasm details may contain the browser's message.
Python initialization and drawing report only the exception type: their message
and traceback are never sent back, inserted into the page or printed to console.
The UI enforces this suppression again when it receives a Worker message.

`worker.onerror` remains prevented and is logged once with `[CFT]`, a phase,
an exception class and permitted detail. Startup filename information is limited
to the basename and line number; URLs in browser text lose paths/query/fragment.
If an unexpected Worker error happens after entering Python, detail is suppressed
there too. The normal data-loading timeout remains 30 seconds; runtime timeouts
also identify their last known runtime phase. Genealogy stays out of console logs.

## Administrator self-test

The administrator settings page offers **Check runtime**. It sequentially fetches
`cft-worker.js`, `pyodide.mjs`, `pyodide.asm.wasm` and `python_stdlib.zip`, displaying
status, Content-Type, Content-Encoding and decoded body size. `—` means the header
was absent; `""` distinguishes a present but empty value. Rows are inserted as text.
The button then creates a local Worker with the fixed `type: 'check'` command.
Initialization stops after importing `draw`, before any drawing or genealogy
global is created. The command contains just `id`, `type` and `base`.

No tree, person, family, user-supplied Python, or export is part of the check. It
contacts only the module's same-origin assets. The settings page remains guarded
by the existing site-administrator permission. A check times out after 30 seconds,
terminates its Worker, and allows retry. Its success applies to this browser and
the tested runtime delivery; it is not a chart-content or performance test.

## Identity response header fix

`RuntimeAsset` used to set a present but empty Content-Encoding for identity
responses as a middleware compression guard. It now omits that header entirely
for identity, including HEAD/304, and sets it only for `br` or `gzip`.

For a request with no Accept-Encoding the core's CompressResponse finds no
gzip/deflate method, so it leaves the response uncompressed. The current manifest
provides gzip and Brotli representations for all runtime assets; normal browser
requests advertising these use the already encoded response. Core compression
also does not classify `application/wasm` or `application/zip` as compressible.
The encoding selection algorithm itself has not changed.

This corrects the empty-header/proxy interaction suspected in #62. Confirmation
on ro-la's own hosting setup in Edge/Chrome remains pending after a release.
Do not treat successful local tests as that external confirmation.

## Targeted checks

- `tests/browser/runtime-diagnostics.cjs`: a deliberate error for every phase,
  including blocked Wasm CSP and a wrong module MIME type. All check exactly one
  CFT console record and the matching status code. Python import/draw mocks plus
  one actual Pyodide ValueError containing a synthetic person name verify that
  neither name nor traceback reaches visible output, Worker error data or console.
- `tests/browser/runtime-self-test.cjs`: opens real administrator pages on the
  marked synthetic sites `build/2260-sites/core22` and `core23`, on loopback ports
  18832/18833. Chrome/Firefox fetch the real RuntimeAsset responses and initialize
  the real packaged Python runtime. It checks all four rows and that no cft-data
  request or genealogy command is sent. Servers and Workers are stopped afterward.
  Use the matching installed Playwright browsers; `CFT_TEST_BROWSERS=firefox` can
  select the remaining browser independently.
- `RuntimeAssetTest`: requests without Accept-Encoding have no Content-Encoding
  on GET, HEAD and 304 for the four main assets, and compressed variants retain
  their actual encoding. Admin and translation tests also cover the new UI.

The original CFT, Pyodide and GPL binding sources/pins are unchanged. The owned
Worker copy and its gzip/Brotli representations and manifest fingerprint must be
rebuilt together (`python scripts/package-runtime.py --offline`). The regular
frontend build now also produces `runtime-check.min.js`; the package inventory
discovers that asset through the literal reference in the administrator view.
