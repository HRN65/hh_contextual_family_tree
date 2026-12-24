# Administrator and personal chart settings (#24 / #39)

## Administrator defaults

Open the module configuration in webtrees administration. Defaults apply across
all trees. Guests use these defaults. Signed-in users can override display values,
but cannot change access permissions, privacy rules, fonts or the four module colors.

The family-page button has a separate site-wide switch, enabled initially. When
switched off, CFT outputs neither its family-page button nor its enhancement script;
the check precedes all family-record lookups. The normal module preference lookup
still occurs. Chart-menu entries and the chart itself remain available.

## Personal preferences

The gear button in the chart toolbar opens a modal dialog for signed-in users.
**Apply chart preferences** saves only differences from administrator defaults in
the webtrees user profile and redraws using the existing worker. **Restore
administrator defaults** removes those differences. New administrator defaults
therefore apply to fields the user has not customized. The dialog also works after
root changes. Changing the ordinary generations selector affects the current chart;
the default-generations field controls subsequent default entries.

Administrator **Restore original chart defaults** restores the original values and
colors and re-enables the family-page button. Personal user overrides are retained.

## Options

| Option | Default / range |
|---|---|
| Default ancestor generations | 2; 1–6 above the root couple |
| Maximum lifespan | 95; 65–130 years, for layout estimates, not privacy rules |
| Dates, ages, other marriages, title, footer | on |
| Font size factor | 1.0; 0.5–2.0 |
| Name word length | 25; 4–30; explicitly saved values are retained |
| Box width factor | 1.0; 0.5–3.0, step 0.1 |
| Automatic couple timespan | on |
| Fixed years per box height | 100; 100–250, used when automatic span is off |
| Palette | CFT paper palette or administrator module palette |
| Return-arrow vertical clearance | 1.0; 0–2.5 |
| Long-arrow horizontal/vertical offsets | 0; −1 to 1 |
| Long-return-arrow horizontal/vertical offsets | 0; −1 to 1 |

The administrator chooses male, female, other and unknown module colors. Both
palettes keep a white background. All other original renderer settings retain their
original defaults. The module fixes the font family to its existing sans-serif path.

## Data flow and validation

Only the listed options are accepted; numeric values are clamped to their ranges.
Invalid numeric values use the corresponding default. Colors must be six-digit
hex values. Users can select the module palette but cannot override its colors.
Server-side permissions and CSRF middleware remain applicable to saving preferences.

The data endpoint supplies effective options and the administrator palette in
`renderer.options` and `renderer.palette`. The adapter calls the original
`visual_options()` and passes the same resulting maximum age to `compute()`.
Chart and legend receive the same options. The original source files are unchanged.
The Gramps configuration provider for module colors is scoped to one drawing and
then restored. Exports and print use the resulting SVG, so their colors agree.

## Storage and privacy

Administrator settings are module preferences. Personal settings are saved under
`hh_cft_options` in the user's webtrees profile, without person/family identifiers
or genealogy. The existing browser storage key only remembers legend visibility.
The optional `privacyNotices()` report includes both kinds of display preference.
No external storage, rendering service or module dependency is introduced.

## Focused validation

- Three PHP cases per core (2.2/2.3), 27 assertions: bounds and field whitelist,
  administrator/guest separation, personal reset, configuration page, family-button
  switch, endpoint options and admin reset.
- One Python check: configured maximum age reaches original compute and the palette
  provider is restored after use.
- One Pyodide worker, seven drawings: individual SVG changes for maximum age,
  dates, font factor and other marriages; module colors in chart/legend and a
  subsequent default drawing without color leakage.
- Lint, build, targeted PHPStan and gettext compilation. No full suites, theme matrix,
  performance runs or broad browser tests were run for this change.

## Place display (#21 / #60)

Administrator defaults and personal overrides distinguish recorded GEDCOM `PLAC`
(initially enabled), local `_LOC` hierarchies at the event date/today, and optional
GOV hierarchies at the event date/today. The existing `_LOC` preferences retain
their meaning. Any combination is possible; if all are off, PLAC is restored.
GOV requires an enabled, compatible GOV4Webtrees module and an explicit GOV ID.
GOV data loads only when opening a person popup, not while preparing the chart.

**Allow time axes in the chart** is a site-wide administrator setting (#31), initially
off. It decides whether **Display time axes** is offered in the personal chart
preferences. The administrator's own **Display time axes** default applies to guests
and to users without a personal choice. If the permission is withdrawn, the axes and
the option disappear; personal choices are kept.

Time axes apply to the chart page, the person tab, exports and printing. Each
generation gets its own axis segment, repeated at the left and right margins, with
years increasing downwards. All segments use the same number of years per height.
Couples of one generation move vertically so that every box starts and ends at its
years; couples without usable dates are centred and have no calendar position. The
tree becomes taller and may therefore be drawn smaller.

**Hidden confederations (GOV identifiers)** is a site-wide administrator setting (#71).
It lists confederations that GOV hierarchies leave out, by default the League of
Nations, the United Nations and the European Union. Identifiers or copied GOV
addresses are separated by commas, semicolons or white space; other entries are
dropped when saving. An empty field shows all confederations, and **Restore original
chart defaults** restores the initial list.

PLAC initially follows the existing webtrees place-display preference. Other
choices are complete place, locality alone, locality and country name, or locality
and ISO2/ISO3 country code. The locality is the first comma-separated component;
country is the last. Unknown country names, including historical ones, are
preserved. Existing country names retain their recorded language; ISO codes are
expanded using the core country list (English fallback on webtrees 2.3).

Hierarchies remain complete and administrative; religious links are not mixed in.
Local names prefer the interface language. Date ranges crossing a hierarchy change
show dated variants; parallel administrative parents remain alternatives. Missing
or open event dates produce an explicit unknown historical result, never an
unlabelled today fallback. Source and time reference stay visible when equal rows
are merged. Core permissions, an isolated request cache and processing limits
apply throughout. [Complete place-display contract and test checklist](places.md).

## View-local annotations (#32)

The chart gear dialog offers **Annotation for this view** to guests and signed-in
users. Enter up to 2,000 characters, including line breaks, and choose horizontal/
vertical anchors (0–100 percent, from left/top), width (10–50 percent) and font
factor (0.5–2.0). Form defaults are x 1.5, y 25, width 30,
font factor 1.0. **Apply annotation** redraws the current chart with the existing
data and worker; **Clear annotation** removes only its text, keeps position/size
and leaves the dialog open with other unsaved settings intact. No genealogy is fetched again
for this redraw. Positions are bounded by the original renderer's margins and
available text width; annotations can overlap the chart, so check the result.
The form measures vertical position from the top; its renderer options convert
that value to the original bottom-up coordinate system. Applying the whole
preferences dialog also applies the current annotation draft in page memory,
without putting it in the submitted profile form or causing a duplicate redraw.

The unchanged renderer draws plain text with its own wrapping. The annotation is
part of its SVG, so SVG/PNG exports and browser print/PDF include it automatically.
The original Python files and runtime manifest are unchanged.

Annotation text and placement live only in the open page's memory. They survive
in-page root changes and personal-preference updates, but not a full reload or
new page. They are never put in URLs/history, profile preferences, sessionStorage
or localStorage, and are not submitted to the server. Annotation controls have
no field names and are outside the profile form. User-selected exports can
retain the text as part of the saved diagram; it does not change GEDCOM data.

Focused checks: settings/profile isolation and guest dialog markup on 2.2 and
2.3.0-dev; one small Edge test with bounds, memory state and three real Pyodide
drawings for vertical movement, special-character escaping, export inclusion,
removal, draft preservation and whole-dialog application.
The dialog uses one scrollable body and a fixed footer. A focused layout check
with both core styles covers desktop/mobile widths, a resized textarea, field
separation and the footer's Apply/Reset form association. The annotation remains
plain text; TinyMDE/Markdown formatting is not enabled for this renderer.

## Stable CFT 1.0.0

The original name-word limit is now 25. Explicitly stored administrator and user
values remain unchanged. Wider boxes use the available horizontal generation
spacing; they do not enlarge fonts or child symbols. No automatic name-length
mode or quick selector has been introduced. See [integration notes](upstream-100.md).
