# Abstimmung mit dem CFT-Autor

Stand: 6. Dezember 2026.

Hermann Hartenthaler hat José Luís Borges über das Interesse an einem webtrees-
Port informiert und die Fragen zu Adoption/Pflege und Datenschutz angesprochen.
Der Autor hat die Initiative begrüßt, die Portierung unterstützt und sich für
Austausch sowie Erweiterungen des ursprünglichen Entwurfs offen gezeigt.

Diese Unterstützung ist noch keine Detailentscheidung über eine bestimmte
Darstellung sozialer Familien oder einer Kalenderachse. Diese Themen bleiben
Teil der Abstimmung in Phase 3. Urheberschaft, GPL-Lizenz und Paper werden genannt.

Der Fork `hartenthaler/ContextualFamilyTrees` bleibt als Arbeitsbasis für mögliche
Beiträge zum Original erhalten. Das webtrees-Modul lebt im getrennten Repository
`hartenthaler/hh_contextual_family_tree`. Hier wurden noch keine Upstream-PRs oder
weiteren Nachrichten an den Autor versandt.

## Aktualisierung vom 11. Dezember 2026

Laut der vom Maintainer übergebenen Abstimmung sagte José am 9. Dezember eine
eigene Farbe und einen Legendeneintrag für „other“ zu. Mit CFT 0.9.3 beta
(`c1772e83b9c87a153642bf16578404f9af9fcf07`) ist dies im Original umgesetzt.
Die Frage zu Geschlecht X ist damit beantwortet; die Übernahme im Modul bleibt #44
nach dem Upstream-Update #45. Weitere Anpassungen betreffen Rufnamen (#46) und die
Wurzelauswahl über Familien beider Partner (#47).

Claudes native Cairo-Probe mit `cft-test-people.json` zeigt eine korrigierte
Rückkehrkurve statt Bertas bisheriger Schleife. Eine Bestätigung mit Pyodide
steht in #45 aus. Laut Übergabe blieb `cft_preprocessing.py` unverändert.
Diese Angaben stammen aus der Übergabe; die technische Nachprüfung erfolgt bei #45.
