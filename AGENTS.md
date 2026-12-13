# Working guidelines

- This module is independent; do not introduce dependencies on other Hartenthaler modules.
- Preserve the original CFT design and attribution. Record the upstream commit for ports and reference tests.
- All genealogy sent to browsers must pass webtrees tree, component, record, fact, name and relationship checks.
- Do not infer public existence from protected family links or persist genealogy in browser storage by default.
- Keep text, layout estimates and recorded genealogical dates separate.
- Use literal module-owned messages directly in I18N::translate(), translateContext() and plural() so Poedit can extract them.
- Reuse core-owned terms through the local MoreI18N::xlate()/xlateContext() adapter with literal arguments. Match the actual core key and context on 2.2/2.3; keep these terms out of POT/PO/MO. Do not copy core translations or add extraction keywords for xlate helpers.
- Compile translations without fuzzy entries. Check PHP syntax and gettext formats after changes.
- Follow the decisions and acceptance criteria in docs/requirements.md and docs/issues.json.
- Tests must cover webtrees 2.2 and 2.3. Do not claim a running-server test from a loader-only smoke test.
