# Change log

## Unreleased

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
