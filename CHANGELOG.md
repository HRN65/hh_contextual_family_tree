# Change log

## Unreleased

- Add optional time axes (#31): one axis segment per generation at both sides of the
  chart, with couples aligned to a common calendar scale. Administrators allow time
  axes in the module settings; users then choose whether to display them.
- Match the highlight frame to narrow person boxes in charts with many generations.

## 2.2.6.5 — 2026-12-24

- Show confederations such as Austria-Hungary and the German Confederation in GOV
  hierarchies. Administrators can hide confederations by GOV identifier, by default
  the League of Nations, the United Nations and the European Union; thanks to ro-la
  for the report (#71).
- Drag the diagram with the mouse from anywhere, including persons and child symbols;
  clicking a partly visible person no longer moves the diagram (#73).
  Thanks to Przemek Wiech (PeWu) for the ideas behind #72 and #73.
- Keep the selected person highlighted while the details popup is open, and mark
  all occurrences of that person in the diagram, including child symbols (#72).

- Use the common GOV service identity and link its privacy notice to CompGen's privacy policy.

- Update the Dutch translation, thanks to TheDutchJewel (#66).

- Use the same person popups and click/double-click controls in the person tab;
  keep CFT active when opening another person and preserve the selected root family.
- Add the standard control-panel breadcrumb to the module settings.
- Omit place rows and unavailable-GOV notices for events without an accessible place reference.

## 2.2.6.4 — 2026-12-18

- Clarify date-range handling and biological descendants in the legend; remove
  internal child-status letters from its user-facing labels.
- Identify the affected person in parent-family warnings so they cannot be mistaken
  for a warning about the root; suppress ambiguous-parent notices when their
  parent selection is outside the displayed ancestry.
- Add view-local diagram annotations with text, position, width and font controls;
  include them in exports and print without saving them in profiles or browser storage (#32).
- Separate recorded PLAC, local shared-place hierarchies and optional GOV hierarchies
  in person popups, with explicit sources, time references and dated variants (#60).
- Load GOV hierarchies on demand through GOV4Webtrees without delaying chart preparation;
  retain local place display without that optional module.
- Preserve place text when no ISO code is known and support country-only ISO formatting.

- Move the chart in the direction of the pressed arrow key.

## 2.2.6.3 — 2026-12-18

- Correct ancestor terminology and obvious errors in Norwegian Bokmål/Nynorsk,
  and complete all current interface messages in both catalogs.
- Fix update metadata for Custom Module Manager.

- Update the unchanged original CFT calculation and renderer to stable 1.0.0
  (`874dbbf`), with thanks to José Luís Borges.
- Preserve recorded child and family order, including undated children and unions;
  base family markers and root choices on source order while keeping popup events chronological (#55).
- Raise the unset name-word limit to 25, add adjustable box width and long-return-arrow
  offsets, and retain explicitly saved settings. The proposed name-length automatic mode
  is superseded; the broader abbreviation discussion remains open (#64).

- Add Norwegian Bokmål and Nynorsk translations contributed by HRN.

- Automatically include every translation catalog in module packages and check
  every PO file in CI, without maintaining a language list in code.

- Define the ancestor-generation limit once and share it across the reader,
  request validation, chart selector and settings.

## 2.2.6.2 — 2026-12-16

- Fix chart start in Chromium behind proxies that compress responses (#62).
- Identify runtime startup failures by phase and add an administrator runtime
  self-test with file/header checks and Python startup without family data (#62).

- Keep person-detail popups readable in JustLight/JustBlack and extension dark
  palettes by matching their text, header, background and arrow to the page (#63).

- Exclude disproven parent–child links from biological ancestry and child rows;
  flag challenged links in person popups and warn when exclusions leave no
  biological parent family. Respect link-fact privacy (#61).

- Fix slow or timed-out chart loading with shared places by reusing isolated,
  request-local place data while preserving historical names and privacy checks (#57).

## 2.2.6.1 — 2026-12-14

- Restore the chart-menu icon and label alignment using the standard webtrees theme icon.

- Improve theme-aware control contrast, zoom-independent visible focus, keyboard
  navigation to off-screen people, responsive legend/export/popover layout and
  touch controls. Keep the chart white and isolate SVG geometry on RTL pages (#28).

- Add the complete Dutch translation by TheDutchJewel, including chart settings
  and the compact person tab (#56).

- Move the obsolete reader-request adapter out of production code into test support
  and remove its obsolete translation source references.

- Confirm saved or reset administrator settings with the standard webtrees
  success message.

- Remove duplicate build sources from installable packages and verify their
  contents against entry-point references and the runtime manifest.

## 2.2.6.0 — 2026-12-13

- Add a compact, lazily loaded person tab with two ancestor generations, zoom/fit,
  direct links to person pages and a full-chart link preserving the root family (#26).

- Fit the print/PDF chart to the available page area instead of a fixed height,
  keeping smaller paper formats on one page. Verify vector PDF output with
  selectable text and embedded fonts in Edge and Chrome (#25).

- Complete focus-child navigation with an explicit partner-family root action,
  offered only when an accessible own family exists (#22).

- Configure popup places using PLAC, historical and/or current shared-place
  hierarchies, with administrator defaults and personal overrides. Offer full,
  locality-only and country-name/ISO-code PLAC formats while preserving core
  privacy checks and the webtrees display preference as the default (#21).

- Add administrator defaults and a personal chart-settings dialog with reset,
  original renderer options, four-color module palettes and matching chart/legend/export
  output; allow disabling the family-page button (#24/#39).

- Document the shared webtrees privacy checks with Privacy Assistant and report
  legend preferences and chart safeguards to the optional Legal Notice module (#27).

- Show person and family events together in chronological order in person popups,
  using webtrees date values and placing undated events last (#53).

- Show family-event type and date before the associated partner in person popups,
  retaining the family link on each event (#54).

- Use visible recorded ages at death for child glyphs when birth dates are missing,
  including one-day-old children with only a death-date range. Keep deceased children
  without birth or age information visible and preserve the original recorded dates (#52).

- Show anonymous, non-interactive private-child glyphs only when permitted by
  the webtrees tree preference; preserve protection of records and facts (#43).
- Offer chronological root-family choices through the unions of both partners (#47).
- Add English/German user guides and clarify installation, privacy and export (#35).
- Use recorded call names from `_RUFNAME` or webtrees star notation, removing
  the star from displayed names while preserving name privacy (#46).

- Enable the original diagram in the regular package using local module workers;
  detect blocked WebAssembly promptly and verify startup/retry under webtrees CSP (#49/#50).

- Reuse webtrees standard vocabulary without overriding core translations;
  remove duplicate module catalog entries (#48).

- Bundle Doug Blank’s GPL-approved Cairo/Pango stand-ins with verified source
  pins and license notices (#49).

- Distinguish GEDCOM SEX X (Other) from Unknown in partner and child glyphs,
  preserving recorded family roles and using each webtrees version's own sex
  labels in the legend (#44).

- Keep SVG clipping independent across graphics and add pinned renderer-contract
  checks for options, safe text output and compatibility (#42).

- Update the unchanged original CFT sources to 0.9.3 beta (`c1772e8`), with improved
  connecting-arrow curves and text placement, plus distinct Other/Unknown legend entries (#45).

- Open the ordinary person page for editing, where webtrees applies the user's
  permissions; remove the duplicate raw-GEDCOM-editor action from person popovers (#41).

- Reuse the Pyodide worker across root and partner changes instead of loading
  Python again for every chart. Cancel, timeout, runtime errors and leaving the
  page dispose it; retry creates a fresh runtime (#40).

- Add a privacy-checked contextual-family-tree button on family pages, preserving
  the selected family for people with several partners, without changing core views (#19).
  Unsupported layouts and error pages remain unaffected; the button is hidden in print.
- Add the original renderer's translated legend beside the chart, with child
  codes, drawing conventions and the Borges citation; remember only its open state (#16).
- Export the complete chart as SVG or PNG (1×/2×/4×), optionally including the
  legend, with source/date/citation and a dedicated landscape print view (#17).
  Zoom, interaction overlays and popovers are excluded.
- Add accessible person/child details on the original diagram, with permitted
  events, links and partner selection for root changes (#38).
- Add pointer/keyboard zoom and pan, touch pinch, fit and full screen, plus
  in-page navigation and browser history with renewed access checks (#15).
- Explicitly allow chart GET requests with webtrees 2.2 router defaults left by
  other modules; use “Kontext-Familienbaum” consistently in German.
- Package the pinned local Pyodide runtime and original CFT sources with gzip/Brotli
  delivery, streamed assets and worker integration (#37).
- Add translated loading, cancellation, retry and error states, validate SVG/hit
  output, and clarify that ancestor generations are counted above the root family.
- Complete German/English UI and renderer messages, preserve Python placeholders,
  and test German locale aliases and ordinary Poedit extraction (#18).

- Add a privacy-checked chart-data endpoint with the original PeopleMap format,
  visible person/family events, permitted actions and places using webtrees display preferences.
- Bound chart-data responses and add direct HTTP/privacy tests for both supported cores,
  with reproducible endpoint timing and query measurements.
- Record E-8: plan bundled Pyodide with precompressed assets; refine follow-up tasks
  for focus-child actions, settings, annotations and browser-based PDF printing.

- Choose the original CFT renderer via local Pyodide as the sole architecture (E-7);
  replace port tasks with runtime and hit-region integration, retaining SVG-based tools.

- Add the contextual-family-tree entry in the charts and person-box menus,
  with individual search, generation and partner selection, and bookmarkable URLs.
- Add chart controls and explicit loading/unavailable states.
- Document isolated Pyodide feasibility measurements and upstream coordination.
- Add calendar-normalized dates, accessible root-family selection and a bounded
  biological-family reader producing the CFT PeopleMap reference format.
- Respect webtrees tree, component, record, name, fact and relationship privacy
  before exporting data; add guest/member/administrator and direct JSON-request tests.
- Extend the real-core CI matrix with reader/date/privacy tests and static analysis;
  add a GEDCOM-derived Python reference fixture and German reader messages.
- Complete the Phase 0 foundation: verify module management in running webtrees
  2.2.6 and 2.3 development installations.
- Add CI for both cores, PHPStan level 8, PHPUnit and real GEDCOM import/module
  discovery tests; prepare conditional ESLint and JavaScript build checks.
- Add a documented synthetic GEDCOM fixture covering family, date and privacy
  edge cases, with tested webtrees imports and a Gramps 6.0 import adapter for
  unsupported event-level restriction tags.
- Establish the independent module, translation catalogs and project documentation.
- Track the adapted CFT implementation plan in GitHub issues.
- Record the review of huhwt-wtlin and GVExport as design input.
- Add the reference harness for the preprocessing port (CFT-04): pinned upstream
  check, PeopleMap/rows formats, synthetic sample with golden output, self-tests and CI job.
- Analyse the Gramps Connect integration of CFT; add N-08, open decision E-7
  (JavaScript port vs. original renderer via Pyodide) and spike CFT-37.
