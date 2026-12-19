# Compact person tab (#26)

The module also implements webtrees' standard tab interface. Administrators can
configure the tab's visibility, access level and position through the ordinary
webtrees tab administration. Both chart and tab permission must allow access;
enabling the tab does not bypass a restricted chart component.

## Behavior

The initial person page contains only the tab entry. `canLoadAjax()` is true:
webtrees requests the tab HTML when the tab is opened. JSON, runtime assets and
the module Worker start only after that HTML is inserted. Returning to an already
loaded tab keeps the same viewer and Worker. Page navigation releases the Worker
and request-local genealogy. No genealogy is stored in browser storage.

The compact view uses the same canonical root selection, privacy policy,
versioned local runtime and SVG validation as the chart page. It always shows
the root plus two ancestor generations, initially fitted. Personal renderer
settings still apply, except that title/footer are suppressed in the compact
view without changing the saved preferences. The tab uses the same authorized
popup events, place sources and family links as the full chart. Details stay
outside the Worker; GOV remains deferred until a popup is opened.

Controls are zoom in/out, fit and **Open full chart**. The latter preserves the
selected root family and the two-generation setting. A click/tap or Enter/Space
opens the same popup as on the full chart.
Double-click, Shift+Enter or the popup root action opens the selected person
with `#tab-<module name>`, the core convention for keeping CFT active. A family
selection is passed as `cft_family` on that person-page URL. Since the core loads
tab HTML through a separate AJAX request, the tab script forwards this value to
ChartData, which revalidates the family and access rules. The full-chart link is
updated from the validated response. Normal person links also keep the tab active.
Private anonymous child glyphs remain non-interactive. If no accessible root couple exists, the ordinary
no-root message appears without fetching JSON or starting Python. Cancel/retry
are available for startup errors. The full chart retains its existing controls.

## Targeted checks

`PersonTabTest` checks the real core tab shell, lazy HTML, shared root/configuration,
fixed generation limit, authorized popup JSON, CFT fragments and separate tab
permission on the JSON endpoint under webtrees 2.2/2.3. The existing chart-page root test is also used.
With `CFT_TAB_CAPTURE=1` it writes fictional tab HTML/JSON to ignored `build/`.

`tests/browser/person-tab.cjs` uses those responses with a **simulated Worker**
to check delayed data/Worker startup, repeat opening, compact controls, fit,
canonical full-chart link, single-click popup, family choice and person navigation
retaining the tab. It does not claim another live server/Pyodide acceptance test.
The original drawing and its source pins have
not changed. This intentionally small scope follows the maintainer's test limit.
