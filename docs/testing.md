# Testkonzept

## Automatisierte Grundlagen und TreeReader

| Prüfung | Umfang |
|---|---|
| PHP-Syntax | PHP 8.2, 8.3 und 8.4; Modul, Skripte und Tests |
| gettext | Deutscher Katalog: `msgfmt --check --check-format` |
| PHPStan | Level 8, keine Baseline; Produktcode und Einstiegspunkte gegen die echten Klassen beider Cores |
| PHPUnit | Fixture-Struktur, eindeutige XREFs, reziproke Familienverknüpfungen, Pflichtfälle und eng begrenzte Gramps-Konvertierung |
| Core-Matrix | webtrees 2.2.6 und 2.3.0-dev jeweils mit PHP 8.3 / 8.4: Loader, Import/Discovery, Datum, Reader und Datenschutz; 57 Core-Tests: 797 Assertions (2.2), 792 Assertions und ein Aura-spezifischer Skip (2.3) |
| Referenz-Harness | Gepinntes Python-Original, SHA-256, zwei Golden-Outputs einschließlich GEDCOM-Reader-Fixture, 13 Selbsttests |
| Frontend | ESLint und esbuild für cft.js aktiv; CI prüft das erzeugte Bundle und Runtime-Prüfsummen/Kompression sowie beide Adapter-Golden-Outputs |

Die Core-Matrix nutzt unveränderliche Referenzen:
- webtrees 2.2.6: `a24c8bf3f9ccdeae4d0504135a71fee949cb76c0` (Release-Tag).
- webtrees 2.3.0-dev: `5db0d582aed2cf7c5e72def6efc74f1b6bccef2e`.

Die aktuelle 2.2.6- und 2.3-Core-Syntax benötigt PHP 8.3. Deshalb läuft die
Core-Matrix ab 8.3; die separate Syntaxprüfung des Moduls schließt 8.2 ein.
Seit CFT-05 bis CFT-08 verwendet auch PHPStan den tatsächlichen Core über
`CFT_CORE`; die kleinen Phase-0-Stubs wurden entfernt. Die ausführbare
Integration verwendet ebenfalls den echten Core. Getrennte CI-Jobs verhindern
das Vermischen der beiden Core-Versionen im Analyse-Cache.
Entwicklungswerkzeuge liegen isoliert unter `tests/tools`; sie werden nicht für
den Betrieb installiert. Composer- und npm-Lockdateien fixieren die Werkzeuge.

```sh
composer install --working-dir=tests/tools
php tests/tools/vendor/bin/phpunit
php tests/module.php /path/to/webtrees-with-vendor
# CFT_CORE auf den frischen Test-Core setzen (PowerShell: $env:CFT_CORE='...').
CFT_CORE=/path/to/webtrees php tests/tools/vendor/bin/phpstan analyse --no-progress
CFT_CORE=/path/to/webtrees php tests/tools/vendor/bin/phpunit -c phpunit-core.xml
```

Für die Imports einen **frischen, wegwerfbaren Core-Checkout** mit dessen
Produktionsabhängigkeiten verwenden. Keine konfigurierte Installation verwenden.
`tests/install-module.py` kopiert ausschließlich das Modul-Payload und setzt eine
Testmarkierung. `tests/integration.php` verweigert konfigurierte/unmarkierte
Installationen und nutzt standardmäßig eine SQLite-Datenbank im Arbeitsspeicher.

```sh
composer install --working-dir=build/webtrees --no-dev
python3 tests/install-module.py build/webtrees
php tests/integration.php build/webtrees
```

Dabei werden das Core-Schema und ein Testbaum erzeugt, die GEDCOM-Datensätze
über den echten `GedcomImportService` importiert und Datensatz-/Indexanzahlen
geprüft. PEDI, Julianisch und Datenschutzmarkierungen müssen erhalten bleiben.
Anschließend muss `ModuleService` das installierte Modul einschließlich Titel
und echter MO-Übersetzung finden. Der HTTP-Upload-Dialog ist damit nicht getestet.

## Sichtprüfung und Gramps

Am **6. Dezember 2026** wurden zwei isolierte, laufende lokale Installationen
(webtrees 2.2.6 und der oben gepinnte 2.3.0-dev-Stand, PHP 8.4.21 / SQLite)
mit synthetischem Administratorkonto im headless Edge geöffnet. In beiden
Modulverwaltungen erscheint der Moduleintrag mit Titel, Beschreibung, Version
0.1.0, Autor und Support-Link. Screenshots liegen lokal unter
`build/screenshots/modules-18822.png` und `modules-18823.png`.
Dies ist zusätzlich zum Loader-Test ein echter Browser-Sichttest; das Diagramm
selbst existiert noch nicht.

Reproduktion: zwei frische Test-Checkouts wie oben vorbereiten. Für jede Site
`CFT_TEST_BASE_URL` auf `http://127.0.0.1:18822` bzw. `:18823` setzen und
`php tests/integration.php <core> --install` ausführen. Diese Option erzeugt eine
neue synthetische Datenbank und Konfiguration und verweigert vorhandene Daten.
Server ausschließlich an Loopback binden:

```sh
php -S 127.0.0.1:18822 -t build/site22 build/site22/index.php
php -S 127.0.0.1:18823 -t build/site23 build/site23/index.php
node tests/browser/module-management.cjs
```

Der optionale Browser-Smoke-Test benötigt lokal verfügbares Playwright und Edge.
Er nutzt nur die dokumentierten synthetischen Test-Zugangsdaten, meldet sich normal
an und prüft den sichtbaren Moduleintrag. Der Browser-Test läuft derzeit lokal;
die CI-Core-Matrix führt Loader, Import und Discovery ohne Browser aus.

Die Importergebnisse für **Gramps AIO64 6.0.6** und beide webtrees-Versionen sowie
die ausdrücklich begrenzte Gramps-Anpassung für Ereignis-RESN sind im
[Fixture-Handbuch](../tests/fixtures/README.md) dokumentiert.

## Diagrammseite und Pyodide-Spike

Am **7. Dezember 2026** wurde die [Diagrammseite](chart-page.md) zusätzlich
in laufenden, isolierten 2.2.6- und 2.3-Installationen mit Edge geprüft.
`tests/browser/chart-page.cjs` testet die Core-Autovervollständigung,
Personen-/Partnerwechsel, Generationenauswahl, kanonische URLs und Hinweise.
Die sieben neuen Core-Tests prüfen außerdem Maskierung, ungültige Parameter,
fremde Familien und die Trennung von HTML-Seite und künftigem JSON-Endpunkt.
Die Werkzeugleiste ist bis zur Renderer-Umsetzung ausdrücklich deaktiviert.

Der getrennte [Pyodide-Machbarkeitstest](spike-pyodide.md) enthält Messwerte,
nativen Referenzvergleich und Grenzen der Befunde. Er ist kein produktiver
Renderer und kein Bestandteil der CI-Frontend-Builds. Lizenzveröffentlichung,
Upstream-Sicherheitsnachprüfung und ein echtes schwaches Gerät stehen noch aus.

## Öffentlicher Datenendpunkt (#10)

Der [Endpunktvertrag](chart-data.md) beschreibt cft-chart-data/1, Zugriff,
Antwortgrenzen und synthetische Beispiele. Acht weitere Core-Tests decken den
Endpunkt und die Details ab. `tests/browser/chart-data.cjs` prüft die echte Route
als Gast/Administrator in beiden laufenden Installationen; Mitgliedszugriff wird
in der Core-Suite geprüft. Eine wiederholbare dichte Messung mit 510 Personen
steht unter `tests/benchmark/chart-data.php`; [Messwerte](../tests/reports/chart-data-2026-12-07.json)
nennen Abfragen, Laufzeit, Antwortgröße und Grenzen. Shared Hosting ist damit
nicht abgenommen; weitere Leistungstests bleiben #33.

## Referenzvergleich

Der Referenz-Harness (CFT-04, `tests/reference/`) lädt `compute()` aus dem
gepinnten Upstream-Stand (Prüfsumme), rechnet die synthetische PeopleMap
`fixtures/sample-people.json` und vergleicht feldweise mit `expected/sample-rows.json`.
13 Selbsttests decken Vergleichsregeln, Pin-Prüfung, Fehlercodes und beide Fixtures ab.
Der PHP-Port-Vergleich entfällt nach E-7; das Ein- und Ausgabeformat ist in
`tests/reference/README.md` festgelegt. Die GEDCOM-Fixture wird in beiden
Core-Suiten als Administrator in eine Referenz-PeopleMap überführt und gegen
`tests/reference/fixtures/cft-test-people.json` geprüft. Der Python-Harness
verifiziert deren Golden-Output. Dies bleibt die serverseitige Eingabeabsicherung für die Original-Ausführung im Worker (#37).

Die [Reader- und Datenschutzregeln](tree-reader.md) nennen geprüfte Rollen,
Sichtbarkeit von Fakten/Links und die Grenzen der PSR-Anfragetests.

## Geplante Ebenen

| Ebene | Prüfung |
|---|---|
| Datumsnormalisierung | Modifikatoren, fehlende Tages-/Monatsangaben, Kalender und Ersatzereignisse |
| TreeReader | Gemeinsame GEDCOM-Fixture mit erwarteten PeopleMaps, Wurzelfamilien und Fokuskind |
| Datenschutz | Gast, Mitglied, Administrator; Namen, Ereignisse und private Verknüpfungen; direkte HTML-/JSON-Anfragen |
| Original-Ausführung | Gepinntes Python im Worker auf beiden PeopleMaps gegen Golden-Outputs prüfen; kein PHP-Port |
| Original-SVG/Hit-Regionen | Native Referenz und Worker vergleichen; Ahnenschwund, Routingfälle und Upstream-Wechsel absichern |
| Darstellung | SVG-Struktur, Screenshots mit Referenz-Gramps-Export, Themes, Tastatur, Touch und kleine Bildschirme |
| Export | SVG/PNG/PDF mit denselben erlaubten Daten, ohne UI-Bedienelemente und ohne Abhängigkeit vom Zoom |
| Leistung | Serverlaufzeit, DB-Abfragen, JSON-Größe, Layout, Textmessung und Renderzeit bei sechs Generationen |

Der [synthetische GEDCOM-Testdatensatz](../tests/fixtures/README.md) liegt vor.
Leistung wird schon für das erste lauffähige Diagramm gemessen, nicht erst am Ende.
Ladezeit-Ergebnisse nennen Hardware, Datenumfang, Rolle und warme/kalte Caches.

## Runtime und Übersetzungen (#37/#18)

[Einbindungsbericht](runtime-integration.md) und [Sprachworkflow](translations.md)
beschreiben CI-, HTTP- und Browserabnahme sowie die Trennung von Produkt und
lokalen Test-Ersatzmodulen. `tests/runtime/test_runtime.py` prüft Pins, rohe/
gzip/Brotli-Dateien und beide Adapter-Referenzen. Die drei Browser-Skripte
`runtime.cjs`, `runtime-fixtures.cjs`, `runtime-errors.cjs` prüfen DE/EN, native
Geometrie, 2/6 Generationen, einen dichten Baum, HTTP-Caching sowie Abbruch,
Wiederholung, reale Worker-CSP und Deadline. Die GPL-Freigabe ist inzwischen
veröffentlicht und geprüft. Paketierung ist in #49 umgesetzt; die Aktivierung wartet auf #50, die explizite
Worker-/CSP- und Runtime-/Sicherheitsabnahme in #50, echte schwache Hardware in #51.
Die offene HTTP-500-Beobachtung für adapter.py wird ebenfalls in #50 untersucht.

## Personeninteraktion und Viewport (#38/#15)

[Bedienung, Architektur und Grenzen](interaction.md) beschreiben die separate
Interaktionsebene und Navigation. Die drei lokalen Browser-Suiten prüfen beide
Core-Versionen und beide Referenzeingaben:

```sh
node tests/browser/interactions.cjs
node tests/browser/interaction-fixtures.cjs
node tests/browser/navigation-errors.cjs
```

Sie setzen die markierten lokalen Testinstallationen mit separaten
Test-Ersatzmodulen voraus. Das reguläre Produkt bleibt unverändert ohne diese
Module. Maus, Tastatur, emulierter Touch/Pinch, Vollbild, Resize, History,
Wurzel-/Partnerwechsel, Maskierung, fehlende Details, Text-/URL-Sicherheit sowie
Abbruch/Fehler/Wiederholung werden geprüft. Die Wiederkehr aus dem Seitencache
wird zusätzlich über ein synthetisches `pageshow(persisted)` geprüft; dies ist
kein Nachweis für das Cache-Verhalten jedes Browsers. Die CI führt weiterhin
keine vollständigen Browser-Renderer-Tests mit diesen Test-Ersatzmodulen aus.

## Legende und Export (#16/#17)

`tests/browser/legend-export.cjs` prüft auf beiden markierten lokalen
Installationen die Original-Legende (Deutsch, gespeichert/geöffnet), SVG mit
und ohne Legende, Zoom-/Pan-Unabhängigkeit, PNG 1×/2×/4× und das eigens erzeugte
Druckdokument. Die PNG-Signatur und IHDR-Abmessungen werden an tatsächlich
heruntergeladenen Dateien geprüft. SVG/PNG wurden auch visuell angesehen.

`tests/browser/export-document.cjs` benötigt nur Edge/Playwright und esbuild,
keine laufende webtrees-Installation: Clip-ID-Kollisionen, lange Unicode-Texte,
Text-/Dateinamenssicherheit und unveränderte Quellgrafik. Der Runtime-Test prüft
zusätzlich die Literalabdeckung der Original-Legendentexte.

Der Druckdialog ist im ursprünglichen Test abgefangen. Die ergänzende gezielte
PDF-Prüfung (#25) erzeugt echte Dateien aus diesem Druckdokument in Edge/Chrome;
Vektoren, Unicode-Text und eingebettete Schriften sind nachgewiesen. Die native
Dialogbedienung und weitere Browser sind nicht umfassend geprüft;
siehe [Details](legend-export.md).

## Familienseiten-Button (#19)

`tests/core/FamilyPageLinkTest.php` prüft den serverseitigen Einstieg auf beiden
Cores einschließlich Baum-/Modul-/Datenschutz, konkreter Partnerfamilie,
reziproken Links und Unterverzeichnis/URL-Rewriting.

`node tests/browser/family-entry-dom.cjs` prüft defensive DOM-Einfügung und
Duplikatschutz ohne laufenden Core. `node tests/browser/family-entry.cjs` nutzt
die markierten synthetischen Installationen auf Port 18832/18833 und prüft
alle sechs Standard-Themes, tatsächliche Klicknavigation, Gast-/Fehlerseiten,
unvollständige Familien und Druck. Hierfür sind keine Test-Ersatzmodule nötig.
[Umfang und Ergebnisse](family-page-entry.md).

## Worker-Wiederverwendung (#40)

`node --test tests/runtime-worker.cjs` prüft ohne Downloads einmalige
Initialisierung, zehn serialisierte Aufträge, passende Antwort-IDs, Bereinigung
der Übergabe-Globals und Wiederholung nach Initialisierungs-/Zeichenfehlern.
Diese Prüfung läuft auch in der Frontend-CI.

`node tests/browser/worker-reuse.cjs` verwendet Edge/Playwright und beide
markierten lokalen Cores mit den getrennten Test-Ersatzmodulen. Der Test misst
zehn Wurzelwechsel, fordert einmaliges Laden von `pyodide.js` und Python-Dateien,
stabilen Wasm-Heap und unter 100 ms warmes Zeichnen für zwei Generationen auf der
Referenzhardware. Zusätzlich prüft er Zurück/Vor, veraltete Antworten,
`pagehide`/BFCache-Rückkehr und Wiederholung nach einer fehlgeschlagenen
Initialisierung. Die Rohmessungen liegen unter `build/issue40/`.

`navigation-errors.cjs` und `runtime-errors.cjs` prüfen ergänzend fehlende Wurzel,
abgewiesene Navigation, Abbruch, Wiederholung, CSP und Timeout auf beiden Cores.
Die Zahlen beschreiben Wasm-Heap und Worker-Zeit, keine Gesamt-RAM-Belegung und
keine vollständige Seitenladezeit. Schwache Hardware bleibt Abnahmepunkt von #36.

## Upstream-Update 0.9.3 (#45)

`tests/native-renderer.py` wird optional mit einer nativen Python-/Cairo-/Pango-
Umgebung gestartet. `CFT_NATIVE_BINDINGS` erlaubt die isolierten Bindings des
Gramps-Testhosts; `GRAMPS_ROOT` nennt unter Windows dessen DLL-Verzeichnisse.
Die Ausgaben liegen unter `build/native-renderer/<voller-upstream-commit>/`.
Für den dichten Fall wird die bestehende synthetische `dense-six.json` verwendet.

`node tests/browser/upstream-renderer.cjs` benötigt beide markierten lokalen
Installationen mit den getrennten Test-Ersatzmodulen und die nativen Ausgaben.
Es prüft beide Referenzeingaben mit zwei/sechs Generationen und den dichten Fall,
SVG-/Legendenvalidierung, native Personen-/Kind-Geometrie, Textmessung und je drei
warme Worker-Durchläufe. `tests/runtime/measure_text.py` instrumentiert dafür
nur die Testläufe; es gehört nicht zum Produkt oder zum Worker-Protokoll.

`runtime-fixtures.cjs` verwendet nun ebenfalls die nativen Dateien des aktuellen
Pins statt der alten 0.9.1-Ausgabe. Die Pixelgrenze für Personen-/Kind-Geometrie
bleibt unverändert. Unterschiede der Schrift-Tintenbereiche werden separat
berichtet. Legende, SVG/PNG-Export und Druckansicht prüft `legend-export.cjs`;
Personen-/Kind-Klickflächen und Navigation prüft `interactions.cjs`.

## Gepinnter SVG-Vertrag (#42)

```sh
npm ci
python tests/prepare-svg-contract.py
npx playwright install chromium
node tests/browser/svg-contract.cjs
```

Unter Windows kann `CFT_BROWSER_CHANNEL=msedge` den installierten Edge wählen.
`--bindings <Pfad>` am Vorbereitungsskript verwendet vorhandene Testdateien,
prüft aber dieselben Hashes. Kein Produktverzeichnis wird durch das Skript geändert.
Die CI installiert Chromium samt Systemabhängigkeiten und lädt `result.json` als
Testartefakt hoch. Der Test benötigt keinen Core oder eine echte Datenbank;
SVG-/Exportintegration wird zusätzlich auf beiden lokalen Cores geprüft.

Der Vertrag hält CFT-/Ersatzmodul-Commits, Dateiprüfsummen, Optionenschlüssel,
Grenzen und Ausgabevokabular fest. Neue Pins oder neue Merkmale erfordern eine
bewusste Vertragsaktualisierung und den vollständigen Lauf vor Übernahme in #49.
Die Optionsmatrix nutzt ausschließlich festes Test-Python neben dem unveränderten
Produkt-Worker; sie erweitert nicht die produktive Nachrichten-Schnittstelle.
[Details, Escaping und ID-Prüfungen](svg-contract-analysis.md#umsetzung-vom-12-dezember-2026).

## Lokale Runtime-Abnahme und PHP-Voraussetzungen (#50)

Die markierten SQLite-Testserver benötigen dieselben PHP-Erweiterungen wie die
getesteten Core-Funktionen. Insbesondere muss `fileinfo` aktiv sein: Andernfalls
scheitert die zufällige webtrees-Hintergrundbereinigung (`DoHousekeeping`, etwa
jede 250. GET-Anfrage) mit `Class finfo not found`. Der Fehler kann deshalb auf
einer beliebigen Asset-Anfrage erscheinen, obwohl deren Handler korrekt arbeitet.
Der erzwungene Kontrollversuch auf 2.3 ergab ohne fileinfo HTTP 500, mit fileinfo
HTTP 200 und exakt dieselben geprüften Asset-Bytes. Der Core wurde nicht geändert.

Vor Start der lokalen Windows-Testserver prüfen und mit denselben Optionen starten:

```powershell
& 'C:/Program Files/PHP/php.exe' -d extension=php_pdo_sqlite.dll -d extension=php_fileinfo.dll tests/server-preflight.php
& 'C:/Program Files/PHP/php.exe' -d extension=php_pdo_sqlite.dll -d extension=php_fileinfo.dll -S 127.0.0.1:18832 -t build/issue11-sites/core22
& 'C:/Program Files/PHP/php.exe' -d extension=php_pdo_sqlite.dll -d extension=php_fileinfo.dll -S 127.0.0.1:18833 -t build/issue11-sites/core23
```

Jeden Server in einem eigenen Terminal starten. Die Anleitung gilt nur für die
markierten lokalen Testinstallationen mit synthetischen Daten. CI installiert
fileinfo ausdrücklich und prüft die Voraussetzungen vor den Core-Tests.

Der Produkt-Worker ist ein ES-Modul (`type: module`) und importiert den lokalen
`pyodide.mjs`-Loader aus dem unveränderten, integritätsgeprüften npm-Paket.
Der Worker-Lebenszyklus-Test verwendet deshalb den ESM-Hook von Node:

```sh
node --experimental-vm-modules --test tests/runtime-worker.cjs
python tests/prepare-svg-contract.py
node tests/browser/svg-contract.cjs
node tests/browser/runtime-assets.cjs
node tests/browser/runtime.cjs rendered
node tests/browser/worker-reuse.cjs
node tests/browser/runtime-errors.cjs
node tests/browser/legend-export.cjs
```

Der eigenständige SVG-Vertragstest setzt absichtlich **keine CSP**: Er weist
nach, dass die Worker-Erkennung keine blockierte `importScripts(data:...)`-Probe
mehr benötigt. Die echten Core-Server testen dagegen die tatsächlichen CSP-Header.
`runtime-assets.cjs` verifiziert 18 Requests je Core mit identity/gzip/Brotli und
Prüfsummen; der Fehlerpfad legt nur lokale synthetische Diagnoseantworten in
`build/issue50/` ab. Die Datenschutz-/Sichtbarkeitstests bleiben in der Core-Suite.

Aktualisierung vom 13. Dezember 2026: Die Paketierung und Runtime-Abnahme aus
#49/#50 sind lokal abgeschlossen; das reguläre ZIP enthält den aktivierten
Renderer mit Modul-Worker. Frühere Hinweise auf fehlende Bindings bzw. eine
noch ausstehende Aktivierung beschreiben den damaligen Stand. Hardware-Messung
auf einem echten schwachen Gerät bleibt #51. [Aktueller Einbindungsstand](runtime-integration.md).

## Abnahme #46, #47 und #43 — 13. Dezember 2026

[Prüfbericht](reports/reader-features-2026-12-13.json): je 70 Core-Tests mit
1207 Assertions (2.2) bzw. 1202 Assertions und einem Aura-spezifischen Skip (2.3),
PHPStan Level 8 auf beiden Cores; drei Fixture-Tests, 14 Referenz-Selbsttests,
neun Runtime-Tests und vier Worker-Tests. Der echte Pyodide-Vertrag umfasst jetzt
250 Diagramm-/Legendenpaare mit 60 Optionsprofilen und 31 negativen SVG-Fällen.
Die anonyme Kinderglyphe bleibt geometrisch erhalten, während die Klickfläche
entfällt. Das Original ordnet sie als `n` nach den datierten Kindern ein.

Die Core-Matrix enthält Besucher, Mitglieder, Baumverwalter und Administratoren,
beide Baum-Einstellungen sowie geschützte Namen, Familien und CHIL-Fakten.
Ein zusätzlicher Regressionstest sichert die Trennung von Strukturansicht und
Originalfamilien-Faktenrechten einschließlich des Core-Sichtbarkeitscaches.

Für laufende Browserprüfungen wurden neue markierte Wegwerf-Installationen in
`build/2260-sites/core22` und `core23` erzeugt. Bestehende Testinstallationen wurden
nicht überschrieben. `runtime.cjs rendered` prüft DE/EN und tatsächliche
MIME-/Kompressions-/Cache-Auslieferung auf beiden Cores. Der gezielte Nachtest
`node tests/browser/reader-features.cjs` verwendet diese beiden Installationen
auf Loopback-Ports 18832/18833. Er ändert ausschließlich deren Baum-Option und
stellt ihren vorherigen Wert im `finally` wieder her. Keine echte Genealogie.

Die ausführbaren Rollen-/Datenschutztests laufen in CI gegen beide gepinnten Cores;
der reale Pyodide-Vertrag läuft im Frontend-Job. Die laufenden Core-Browsertests
werden lokal zusätzlich ausgeführt. Eine neue vollständige Hardware-/Browser-
Zertifizierung wird daraus nicht abgeleitet (#51).

## Regression #52 — Sterbealter bei fehlender Geburt

Die bereitgestellte Familie wurde ausschließlich lokal in einer In-Memory-
Testdatenbank untersucht. Alle fünf Kinder sind enthalten; der beanstandete
Datensatz besitzt kein BIRT, aber DEAT:AGE 1d und einen Sterbezeitraum. Vor der
Korrektur ergibt sich Kindercode n, mit ausgewertetem Sterbealter i.
Keine Namen, Adressen oder Originaldaten aus der bereitgestellten Datei werden
als öffentliche Test-Fixture übernommen.

`tests/core/UnnamedChildTest.php` und die vollständig erfundene Runtime-Fixture
prüfen sechs Kinder: drei Varianten fehlender Namen mit bekannter Geburt,
ein Kind mit ausschließlich Sterbealter/-zeitraum, eines mit ausschließlich
Sterbedatum und eines mit DEAT Y ohne Geburt/Alter/Sterbedatum. Alle bleiben im
Diagramm-Eingang enthalten; Geburt und Sterbezeitraum werden nicht umgeschrieben.
Zusätzliche Fälle sichern versteckte, widersprüchliche und überlange AGE-Werte.

Core-Matrix: 72 Tests / 1309 Assertions (2.2), 72 Tests / 1304 Assertions und ein
Aura-spezifischer Skip (2.3); PHPStan Level 8 auf beiden Cores bestanden.
Zwölf Python-Runtime-Tests bestehen einschließlich unveränderter Golden-Outputs,
Altersgrenzen, ungültiger Angaben und des Vorrangs vorhandener Geburtsdaten sowie
spezieller Beziehungs-Kindercodes. Paket-Prüfsummen und Kompression sind geprüft.

Der SVG-Vertragstest ist um sechs entsprechende Kinderglyphen und den Vergleich
mit/ohne AGE ergänzt. **Dieser abschließende Browserlauf ist noch ausstehend:**
Die automatische Freigabeprüfung für den lokalen Edge-Prozess scheiterte am
Kontingentlimit, nicht an einer Sicherheitsentscheidung. Die früheren Browserläufe
mit bekannten Geburtsdaten ersetzen diese Prüfung des aktualisierten Adapters nicht.

### Targeted place-display checks (#21)

With `CFT_CORE` pointing to either disposable core checkout:
`php -d extension=php_pdo_sqlite.dll tests/tools/vendor/bin/phpunit -c phpunit-core.xml --filter PlaceDisplayTest`.
The three short methods cover PLAC formats and preferences, historical/current
hierarchies with deduplication, and core privacy/cache isolation even with a
permissive extension location factory. They use fictional records only.
`node tests/browser/place-details.cjs` checks multiple popup places, text escaping,
safe links and legacy payload compatibility without loading Python or webtrees.
These are targeted checks, not a full renderer or running-server acceptance test.

### Targeted PDF checks (#25)

`node tests/browser/print-pdf.cjs` creates four small PDFs (Edge/Chrome, A4/A5
landscape) from the actual production print document with fictional SVG content.
No live webtrees server or Pyodide startup is required. With `CFT_PDF_ORIGINAL=1`,
it reuses the already generated fictional `build/issue16-17/18832-legend.svg` and
`18833-legend.svg` instead of starting another rendering matrix.

Install the development-only PDF reader with
`python -m pip install --target build/pdf-tools pypdf==6.5.0`, then run
`python tests/check-print-pdf.py`. The check verifies one page, paper dimensions,
extractable Unicode text, embedded fonts, text baselines inside the page and
vector paths without image rasterization. PDFs and detailed output stay under
ignored `build/issue25`; the summarized original-SVG run is recorded in
[the report](reports/print-pdf-2026-12-13.json).

### Targeted person-tab checks (#26)

With `CFT_CORE` pointing to either marked disposable core checkout, run
`php -d extension=php_pdo_sqlite.dll tests/tools/vendor/bin/phpunit -c phpunit-core.xml --filter PersonTabTest`.
Set `CFT_TAB_CAPTURE=1` to capture fictional HTML/JSON under `build/`, then run
`node tests/browser/person-tab.cjs`. This browser check simulates the Worker:
no additional Pyodide/renderer matrix or running-server acceptance is implied.
[Tab behavior and privacy](person-tab.md).

### Closed package inventory after 2.2.6.0

`python scripts/package-module.py` verifies all runtime representations and checks
the finished ZIP against its entry-point/manifest/support inventory. JS build inputs
stay in the repository; only PHP-referenced JS assets and manifest runtime files
are shipped. Metadata, licenses and editable catalogs have an explicit support list.
The normal `tests/runtime` CI job covers package presence, absence of duplicate
adapter/worker sources, dependency reachability and rejection of extra ZIP entries.
The focused local check uses the two package tests plus existing pin/representation
and golden-output tests; no Pyodide/browser matrix is needed for this cleanup.

### Targeted themes/accessibility checks (#28)

`node tests/browser/themes-accessibility.cjs` uses local core 2.2/2.3 theme CSS and
Bootstrap with the production viewer and synthetic SVG. It covers the six standard
themes in light/dark mode at 360px plus focused keyboard, dialog, RTL and emulated
touch cases. Reduced-motion mode stabilizes color measurements. No live server,
Python worker or new renderer matrix is started. See
[scope and evidence](themes-accessibility.md) for the explicit limits.


### Shared-place performance regression (#57)

Run `PlaceDisplayTest` with `CFT_CORE` pointing to either local core checkout.
The two added regression cases verify that repeated historical/current place
resolutions do not issue additional SQL after their first load, and that changing
from administrator to guest on the same resolver cannot reuse the administrator's
visibility decisions. Existing tests also verify original cache/factory restoration,
protected places/facts/links, date ranges and cycle handling.
See [the investigation and successful server test](performance-57.md).
Temporary loading diagnostics, server timings and opt-in logging have been removed.


### Child-linkage status (#61)

`ChildLinkageStatusTest` uses a small separate synthetic family, without importing
or altering the complex/adoption fixtures. Its three methods cover disproven,
challenged, proven and absent status; unchanged adopted PEDI exclusion; an
alternative eligible parent family; root selection, PeopleMap, popup notices and
a confidential FAMC fact on an otherwise public person. Run this class with
`CFT_CORE` pointing to either the 2.2 or 2.3.0-dev disposable checkout.
The existing `tests/browser/place-details.cjs` also checks notice text escaping.
No new Pyodide/renderer matrix is needed: the original input edges are filtered
before they reach the unchanged calculation and renderer.


### Extension-theme popup contrast (#63)

`node tests/browser/popover-themes.cjs` runs six tiny DOM checks with real
JustLight/JustBlack 2.4.0 palettes and local core 2.2/2.3 Bootstrap, including two
controlled palette-mismatch cases. It checks the production popup's foreground,
background, header, links and close control. Preparation and scope are documented
in [themes/accessibility](themes-accessibility.md#extension-theme-popup-colors-63-15-december-2026).
No live webtrees server or Pyodide worker is started.


### Runtime startup diagnostics and identity headers (#62)

`RuntimeAssetTest::testRequestWithoutAcceptEncodingHasNoContentEncodingHeader`
checks absent Content-Encoding on GET/HEAD/304 for the four main assets, on both
cores. The existing admin/translation cases cover the self-test UI and catalog.
`node tests/browser/runtime-diagnostics.cjs` deliberately fails each fixed startup
phase and checks a real Python error with a synthetic name for information leaks.
`node tests/browser/runtime-self-test.cjs` checks the real admin pages on the
marked local sites with Chrome and Firefox, initializes Python without chart data,
and stops its local servers afterward. See [scope and reproduction](runtime-diagnostics.md).

The recorded run on 16 December 2026 passed five RuntimeAsset methods per core,
six focused settings/translation methods per core, eight deliberately failed
startup cases, four real admin/browser combinations, the runtime pin/compression
check and closed package inventory. No broad render/options matrix was run.
The reporter's own proxy/browser check remains pending after a release.

## Selected-person highlight (#72)

`node tests/browser/person-highlight.cjs` mounts the production viewer with a
synthetic SVG, without a running core or Python. It checks the frame while the
popup is open, repeated occurrences, the child symbol, name labels, every way of
closing and the unchanged original SVG. Set `CFT_BROWSER_CHANNEL=chrome` to use
Chrome instead of Edge. `themes-accessibility.cjs` checks the frame's contrast.

The half-sibling case in `tests/fixtures/komplex-erweitert.ged` (root couple
`X410`/`X411`, three ancestor generations, person `X403`) was checked with the real
renderer in webtrees 2.2.6. The maintainer confirmed it on the test server on
23 December 2026.

## Dragging with the mouse (#73)

`tests/browser/interactions.cjs` drags from a person and a child symbol, separates
a click from a drag at 4 pixels, releases the button outside the chart, uses the
popup afterwards and pans with one finger starting on a person. It needs the two
marked local installations and the real renderer. The maintainer confirmed mouse
and touch use on the test server, including an iPad, on 24 December 2026.
