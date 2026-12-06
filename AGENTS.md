# Working guidelines

- This module is independent; do not introduce dependencies on other Hartenthaler modules.
- Preserve the original CFT design and attribution. Record the upstream commit for ports and reference tests.
- All genealogy sent to browsers must pass webtrees tree, component, record, fact, name and relationship checks.
- Do not infer public existence from protected family links or persist genealogy in browser storage by default.
- Keep text, layout estimates and recorded genealogical dates separate.
- Use literal messages directly in I18N::translate(), translateContext() and plural() so Poedit can extract them.
- Compile translations without fuzzy entries. Check PHP syntax and gettext formats after changes.
- Follow the decisions and acceptance criteria in docs/requirements.md and docs/issues.json.
- Tests must cover webtrees 2.2 and 2.3. Do not claim a running-server test from a loader-only smoke test.
