# Testkonzept

## Bereits geprüft

`php tests/module.php <webtrees-root>` lädt das echte Modul mit den installierten
Core-Abhängigkeiten. Geprüft werden Custom-Module-Registrierung, Metadaten,
Versionsdatei, Update-URL, deutsches MO-Laden und Rückfall für andere Sprachcodes.
Erfolgreich ausgeführt mit webtrees 2.2.6 und 2.3.0-dev.
Das ist kein Sichttest in einer laufenden webtrees-Installation.

Der Referenz-Harness (CFT-04, `tests/reference/`) lädt `compute()` aus dem
gepinnten Upstream-Stand (Prüfsumme), rechnet die synthetische PeopleMap
`fixtures/sample-people.json` und vergleicht feldweise mit `expected/sample-rows.json`.
Zwölf Selbsttests decken Vergleichsregeln, Pin-Prüfung und Fehlercodes ab.
Der PHP-Vergleich wird mit CFT-09 aktiv; das Ein- und Ausgabeformat ist in
`tests/reference/README.md` festgelegt.

Die erste CI prüft PHP-Syntax auf PHP 8.2–8.4 und gettext-Formate sowie den Referenz-Harness. Die umfangreiche
Core-Matrix, PHPStan, PHPUnit, ESLint und ein JavaScript-Build bleiben CFT-02.

## Geplante Ebenen

| Ebene | Prüfung |
|---|---|
| Datumsnormalisierung | Modifikatoren, fehlende Tages-/Monatsangaben, Kalender und Ersatzereignisse |
| TreeReader | Gemeinsame GEDCOM-Fixture mit erwarteten PeopleMaps, Wurzelfamilien und Fokuskind |
| Datenschutz | Gast, Mitglied, Administrator; Namen, Ereignisse und private Verknüpfungen; direkte HTML-/JSON-Anfragen |
| Preprocessor | Python `compute()` und PHP auf derselben PeopleMap; Differenzen feldweise erklären |
| Geometrie | Normierte Koordinaten gegen Python, Toleranz 1e-6; Ahnenschwund und mehrdeutige Kanten |
| Darstellung | SVG-Struktur, Screenshots mit Referenz-Gramps-Export, Themes, Tastatur, Touch und kleine Bildschirme |
| Export | SVG/PNG/PDF mit denselben erlaubten Daten, ohne UI-Bedienelemente und ohne Abhängigkeit vom Zoom |
| Leistung | Serverlaufzeit, DB-Abfragen, JSON-Größe, Layout, Textmessung und Renderzeit bei sechs Generationen |

Die geplante `cft-test.ged` enthält Ahnenschwund, drei Ehen, Scheidung,
Annullierung, Paare ohne MARR, Adoption, mehrere biologische Elternpaare,
ABT/BEF/BET, Kindersterblichkeit, lebende und private Datensätze.
Leistung wird schon für das erste lauffähige Diagramm gemessen, nicht erst am Ende.
Ladezeit-Ergebnisse nennen Hardware, Datenumfang, Rolle und warme/kalte Caches.
