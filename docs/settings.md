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

## Place display (#21)

Administrator defaults and personal overrides include three place sources:
GEDCOM `PLAC` (initially enabled), `_LOC` hierarchy at the event date, and current
`_LOC` hierarchy. Any combination is possible. If all are switched off, PLAC is
restored. No additional place icon or popup is created.

PLAC initially follows the existing webtrees place-display preference. Other
choices are complete place, locality alone, locality and country name, or locality
and ISO2/ISO3 country code. The locality is the first comma-separated component;
country is the last. Unknown country names, including historical ones, are
preserved. Existing country names retain their recorded language; ISO codes are
expanded using the core country list (English fallback on webtrees 2.3).

Shared-place hierarchies remain complete. Standard `PLAC/_LOC` and legacy event
`_LOC` references work without a Shared Places extension. NAME and parent `_LOC`
facts with DATE are selected for the event's entire date range, or for today.
An applicable dated fact takes precedence over an undated fallback. Invalid or
missing event dates produce no historical source; no event date is guessed.
The first applicable fact in GEDCOM order wins if several dated facts overlap.
This does not attempt extension-specific language selection or geocoding.

Identical label/full-name pairs are shown once, retaining the first source's link
(PLAC, historical hierarchy, current hierarchy). Full names remain in tooltips.
Core record and fact restrictions are checked at every shared-place node, including
names and parent links, independently of extension-specific location classes.
A private/missing parent stops the hierarchy at the visible prefix; a private
root/name is omitted. Cyclic hierarchies or more than 32 levels are omitted.
No protected identifiers, counts or placeholders are transmitted.

## Stable CFT 1.0.0

The original name-word limit is now 25. Explicitly stored administrator and user
values remain unchanged. Wider boxes use the available horizontal generation
spacing; they do not enlarge fonts or child symbols. No automatic name-length
mode or quick selector has been introduced. See [integration notes](upstream-100.md).
