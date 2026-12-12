# Lokale Pyodide-Einbindung (#37) und Übersetzungen (#18)

Stand: 12. Dezember 2026. **#37 ist als Runtime-Grundlage abgeschlossen; offene
Produkt- und Abnahmeaufgaben wurden nach #49, #50 und #51 übertragen.**
Die reguläre Auslieferung enthält Pyodide, die gepinnten Originalquellen,
Worker-Adapter und Oberfläche. Sie enthält **keine** Cairo/Pango-Ersatzmodule
aus Gramps Connect. Deshalb bleibt `renderer_ready` im Produkt `false`.

## Was lässt sich auf einem eigenen Testserver prüfen?

- Eintrag im Diagramm-Menü, Personen-/Partnerauswahl, Herkunftsfamilien-Hinweis
  und Generationenauswahl; der Wert zählt Vorfahrengenerationen **oberhalb der
  Wurzelfamilie**, die zusätzlich angezeigt wird.
- Deutsche/englische Oberfläche und der getrennte zugriffsgeprüfte Datenendpunkt.
- Lokale Runtime-Auslieferung mit gzip/Brotli, MIME-Typen und Cache-Headern.
- Die verständliche Meldung, dass das Diagramm in dieser Modulversion noch nicht
  verfügbar ist. In diesem Zustand werden keine Genealogiedaten in einen Worker
  geladen und die Laufzeit wird nicht unnötig heruntergeladen.

Ein Diagramm wird damit auf dem regulären Testserver **noch nicht** dargestellt.
Die Vergleichsbilder stammen aus isolierten lokalen Installationen mit
synthetischen Daten und separat hinzugefügten Test-Ersatzmodulen.

Den **vollständigen Modulordner** nach `modules_v4/hh_contextual_family_tree/`
übertragen: `src/`, `resources/` einschließlich `runtime/`, `module.php`,
`autoload.php`, `latest-version.txt`, `LICENSE`, `composer.json` und `README.md`.
Entwicklungsmaterial wie `build/`, `tests/`, `node_modules/` und `tests/tools/`
gehört nicht auf den Server. `python scripts/package-module.py` erstellt ein
vollständiges Entwicklungs-ZIP mit richtigem oberstem Verzeichnis.
Dies ist kein veröffentlichtes Release.

## Paket und Auslieferung

`scripts/package-runtime.py` prüft die npm-SHA-512-Integrität von Pyodide 314.0.8
und die SHA-256-Werte beider Originaldateien aus CFT 0.9.3 `c1772e8…`.
Die Originaldateien bleiben unverändert. Pyodide-MPL-, Python-3.14.2- und
CFT-Lizenztexte sowie Paketmetadaten stehen in `resources/runtime/licenses/`.
`NOTICE.md` nennt Quellen und Zuordnung. Optionale Pyodide-Wheels gehören nicht
zur Auslieferung und werden von dieser Integration nicht geladen.

| Umfang | Lokaler Stand, gerundet |
|---|---:|
| Runtime-Dateien unkomprimiert | 13,67 MB |
| Auslieferbare gzip-Varianten | 6,37 MB |
| Auslieferbare Brotli-Varianten | 5,50 MB |
| Ganzes Entwicklungs-ZIP | 18,3 MB |
| Entpacktes Modul mit allen Varianten | 25,8 MB |

Die ZIP-Größe ist größer als der Browser-Transfer, weil unkomprimierte Dateien
und beide vorkomprimierten Varianten zusammen geliefert werden (E-8).
Die [Messdatei](../tests/reports/runtime-integration-2026-12-08.json) hält den
gemessenen Stand und seine Grenzen fest.

`RuntimeAsset` liefert ausschließlich feste Manifest-Dateinamen; keine beliebigen
Dateipfade. `/cft-runtime` verwendet die Parameter `v` und `file`. Der letzte
Query-Wert ist beim Basis-URL absichtlich `/`, damit das unveränderte Pyodide
Dateinamen auch hinter `index.php?route=…` korrekt anhängen kann.

Die Route unterstützt GET/HEAD, passende `.wasm`-/`.mjs`-MIME-Typen, gzip/Brotli-
Qualitätswerte und Ausschlüsse, `Vary: Accept-Encoding`, repräsentationsabhängige
ETags/304 und unveränderliche Versions-URLs. Seekbare Dateistreams werden vom
Core in 64-KiB-Blöcken ausgegeben. Ein leerer Content-Encoding-Header bei Identity
verhindert eine erneute Kompression durch die vorhandene Core-Middleware;
auch `gzip;q=0` wurde über echtes HTTP geprüft.

## Worker und SVG

Die Seite lädt Daten getrennt über #10. Der Worker erhält nur PeopleMap,
Rendererparameter, Baumtitel und die endliche Übersetzungstabelle — nicht die
Popover-/Orts-Zusatzdaten. Es gibt keine Quelleingabe für beliebigen Python-Code
und keine CDN-Pflicht. Daten und Arbeitsdateien verbleiben im Speicher.

Die feste Adapterdatei ruft unverändertes `compute()` und `paint()` auf.
G sichtbare Vorfahrengenerationen ergeben G+2 interne Ebenen und G+1 sichtbare
Paarebenen einschließlich der Wurzelfamilie. SVG und Personen-/Kind-/Namens-
Hit-Regionen werden vor DOM-Übernahme geprüft: begrenzte Größe und Knotenanzahl,
zugelassene SVG-Elemente/Attribute, ausschließlich lokale Clip-Verweise,
keine Scripts, Ereignisattribute oder fremden Ressourcen. Hit-Kennungen müssen
in der freigegebenen PeopleMap vorkommen. Interaktion und Navigation aus #38/#15
sind inzwischen implementiert; im regulären Paket fehlt weiterhin der Renderer.

Ladephasen, Abbruch, erneutes Laden, 30-Sekunden-Timeout und blockierte Worker
haben verständliche Meldungen. Veraltete Ergebnisse dürfen die neue Ansicht nicht
überschreiben. Fehler geben weder Python-Traces noch Genealogiedaten an die Seite.
Ein Worker ist trotzdem keine eigenständige Sicherheitsgarantie für beliebigen
Python-Code; nur fest gepinnte Quellen werden geladen.

## Lizenz- und Sicherheitsstand

Am 12. Dezember 2026 wurde [Dougs PR #176](https://github.com/dsblank/gramps-connect/pull/176)
geprüft: `scripts/pyodide-stubs/` steht mit eigener LICENSE, README und SPDX-Köpfen
unter GPL-3.0-or-later. Geprüfter Quell-Pin:
`8a6d010a46b314e69bd339dc548243e654f37462`; PR-Merge:
`01d6f44025ee4ec0df442d441756f32805d1220c`. Der übrige Gramps-Connect-Code bleibt AGPL.
Die drei benötigten Dateien unterscheiden sich vom bisherigen Test-Pin `d784356…`
ausschließlich durch zwei Copyright-/Lizenzkopfzeilen. Die Textmessung über
OffscreenCanvas liegt im Cairo-Ersatzmodul; sie benötigt keine AGPL-Oberfläche.

Die Lizenzblockade ist damit beseitigt. Die tatsächliche Übernahme mit neuen
Prüfsummen, LICENSE/README/Herkunft, Paketprüfungen und Aktivierung wird in #49
umgesetzt. Bis dahin bleiben der bisherige Test-Pin und `renderer_ready: false`
im Produkt unverändert; die Dokumentationsänderung ist keine Aktivierung.

Upstream `738af1a0b924edf196b4bd87ea477e1e4b666efc` schützt Gramps Connects
Gramplet-Ausgabe mit DOMPurify und begrenzten Bildquellen. Die drei Ersatzdateien
sind davon nicht betroffen. Unsere eigene SVG-Prüfung bleibt strenger:
`image`, `href` und `xlink:href` werden vollständig abgelehnt, ebenso Scripts,
Ereignisattribute und fremde Ressourcen. Keine Freigabe von data:- oder
Same-origin-Bildern erforderlich. Runtime-/Sicherheitsnachtests einschließlich
Worker/CSP und des intermittierenden `adapter.py`-HTTP-500 liegen in #50.
Echte schwache Hardware wird getrennt in #51 geprüft; #36 bleibt offen.

## Prüfungen und Messungen

- Beide echten Cores: Runtime-Route, MIME, Stream, Kompressionsaushandlung,
  Versions-/Pfadgrenzen, HEAD/304 und deutsche Übersetzung einschließlich
  Platzhaltern und Locale-Aliassen in PHPUnit/PHPStan.
- CI: Original-Pins, rohe/gzip/Brotli-Prüfsummen, beide Golden-Outputs des
  Python-Adapters, ESLint und reproduzierbarer JavaScript-Build.
- Laufender Edge: reguläre Meldung ohne Renderer und Deutsch/Englisch; anschließend
  vollständiger Render-Test **nur** mit lokalen Test-Ersatzmodulen. Direkte
  HTTP-Prüfungen der tatsächlichen komprimierten Bytes statt automatisch
  dekomprimierter Testclient-Antworten.
- Beide Referenzeingaben mit zwei/sechs Generationen sowie ein dichter Fall
  mit 510 Personen; kalter/warm gefüllter HTTP-Cache mit jeweils neuem Worker.
  Personen-/Kind-Hit-Geometrie der G=2-Stichproben stimmt mit der nativen
  Referenz überein. Namensflächen können wegen Schriftmessung abweichen.
- Reale Seiten-CSP mit `worker-src 'none'`, Netzwerkfehler/Wiederholung,
  Abbruch und deterministisch vorgezogene Deadline wurden geprüft.

Lokal betrug der kalte Transfer im vollständigen **Testaufbau** rund 5,54 MB
(einschließlich der unkomprimierten Test-Ersatzdateien), warm 0 Transferbytes.
Die Worker-Zeit lag für dünne Eingaben bei etwa 3,5–4,3 s kalt und 1,5–2,6 s warm;
für 510 Personen bei 4,6–8,4 s kalt und 2,2–3,1 s warm. Wasm-Heap: 30 bzw. 36 MiB,
nicht gesamter Browser-RAM. Je Konfiguration eine lokale Stichprobe; PHP-Routen,
Kompression und Hostlast unterscheiden sich vom früheren minimalen Spike.
**Ein echtes älteres/schwaches Gerät wurde weiterhin nicht getestet.**

Die Browser-Skripte `runtime.cjs`, `runtime-fixtures.cjs` und `runtime-errors.cjs`
unter `tests/browser/` reproduzieren diese Fälle. `tests/install-test-renderer.py`
verweigert Installationen außerhalb markierter Unterverzeichnisse von `build/`;
es ist ausdrücklich kein Produkt- oder Server-Installationsskript.

## Interaktion nach #38/#15

Die lokale Einbindung besitzt jetzt separate Klickflächen, Bootstrap-Details,
Wurzel-/Partnerwechsel und Ansichtssteuerung auf dem Original-SVG; siehe
[Interaktion und Browsernachweise](interaction.md). Diese Umsetzung hebt die
oben beschriebene Freigabegrenze nicht auf. Das normale Modulpaket enthält
weiterhin keine Gramps-Connect-Ersatzmodule und zeichnet noch nicht.

## Dauerhafter Worker (#40)

Wurzel- und Partnerwechsel, einschließlich Zurück/Vor, verwenden denselben
Worker, solange die Runtime-Basis unverändert bleibt. Das Initialisierungs-Promise
lädt Pyodide, die festen Python-Dateien und die Imports einmal. Zeichenaufträge
laufen nacheinander, damit sich `runPythonAsync()` und die Python-Globals nicht
überschneiden. Jeder Auftrag übergibt die neu vom Server freigegebenen Daten
und aktuellen Übersetzungen; anschließend werden die Übergabe-Globals entfernt.

Die bisherige Ansicht und ihr Antwort-Handler werden bei Navigation entfernt;
Antworten mit überholter Nachrichten-ID werden ignoriert. Abbruch, Timeout,
Laufzeitfehler und `pagehide` beenden den Worker. Auch eine geänderte Runtime-Basis
(etwa nach einem Modulupdate) erzwingt eine neue Instanz. Fehlgeschlagene
Initialisierung wird nicht als dauerhaft abgelehntes Promise gespeichert.
Wiederholen und die Rückkehr aus dem Back/Forward-Cache laden neu.

Dies ändert weder den gepinnten CFT-Stand noch die Freigabegrenze für die
Gramps-Connect-Ersatzmodule. Die Render-Prüfung benötigt weiterhin die getrennten,
markierten lokalen Testinstallationen; #45 aktualisiert den Renderer separat.

### Messung am 11. Dezember 2026

| Core | Warmes Zeichnen, Median / Maximum | Wasm-Heap |
|---|---|---|
| 2.2.6 | 11.8 / 22.0 ms | 30 MiB, stabil |
| 2.3.0-dev | 16.6 / 29.0 ms | 30 MiB, stabil |

Je Core zehn Wechsel mit zwei Vorfahrengenerationen auf Intel(R) Core(TM) Ultra 7 155H und Edge 158.0.4370.61. Die Runtime und sechs Python-Dateien wurden je Worker nur einmal geladen.
Die Zeiten betreffen den Worker, nicht Serverabruf oder DOM-Aufbau. Die erste
Initialisierung ist weiterhin erforderlich; diese Änderung beschleunigt das
Neuzeichnen. [Messwerte und Grenzen](reports/worker-reuse-2026-12-11.json).

## Renderer-Update auf CFT 0.9.3 (#45)

Beide Originaldateien sind auf `c1772e8` festgelegt. Mit getrennten lokalen
Test-Ersatzmodulen wurden beide Referenzeingaben mit zwei/sechs Generationen
und der dichte Sechs-Generationen-Baum auf webtrees 2.2.6 und 2.3.0-dev geprüft.
Die vorhandene strenge SVG-Prüfliste akzeptiert Diagramm und Legende dieser
Standardkonfigurationen unverändert. #42 prüft anschließend den gesamten
Ersatzmodul-Stand, weitere Optionen und mögliche ID-Kollisionen.

Für alle geprüften Personen-/Kind-Klickbereiche beträgt die maximale Abweichung
zur nativen Cairo/Pango-Ausgabe 0 Pixel. Die neue `get_pixel_extents()`-Messung
wurde an übereinstimmenden Text-/Schriftgrößen-Stichproben verglichen:
maximal 4 Pixel Breiten- und 2 Pixel Höhenabweichung beim gemessenen Tintenbereich.
Das ist kein Nachweis pixelgleicher Schriften oder aller Schriftsysteme.
Die Berta-Verbindung verläuft wie im nativen 0.9.3-Renderer mit einer Rückkehr
oberhalb der Heiratslinie; die alte Rückkehr auf Höhe der Linie ist ersetzt.
Die Kurve wird ausschließlich vom Original gezeichnet.

Warmes Zeichnen im erhaltenen Worker (je Fall drei Stichproben auf Core Ultra 7,
Edge 158): etwa 15–35 ms für die kleinen Referenzeingaben, 217–280 ms für
510 Personen/sechs Generationen. Der Wasm-Heap liegt bei 30 bzw. 36 MiB.
Die Testinstrumentierung zur Textmessung ist eingeschlossen; Serverabruf,
DOM-Aufbau und Gesamt-RAM sind nicht enthalten. Schwache Hardware bleibt #36.

[Messwerte](reports/upstream-093-2026-12-11.json) und [Vergleichsbilder](upstream.md).
Die Voraussetzung für reguläres Zeichnen in #37 bleibt bestehen; das Produkt
enthält weiterhin keine Gramps-Connect-Ersatzmodule.

## Analyse des SVG-Vertrags (#42)

Die Analyse vom 11. Dezember vergleicht den Test-Ersatz-Pin mit dem aktuell
geprüften Gramps-Connect-Commit `5fc48c7`. Alle drei Ersatzdateien sind bytegleich.
Die im Issue genannten drei Attribute sind deshalb keine erst später eingeführte
Änderung. CFT 0.9.3 fordert sie nicht an; 242 untersuchte Diagramm-/Legendenpaare
mit 60 Optionsprofilen bestehen die heutige SVG-Prüfung unverändert.

Empfehlung für die nächste Umsetzung: `fill-rule`, `clip-rule` und
`text-decoration` nur mit festgelegten Element-/Enum-Grenzen ergänzen,
Namensräume und lokale Clip-Bezüge genauer prüfen und unbekannte Ausgabe
weiterhin zurückweisen. Kein automatisches Entfernen unbekannter Attribute.

Gekürzte Surface-IDs können kollidieren; ein Browser-Versuch mit zwei erzeugten
SVGs bestätigt falsche Clip-Zuordnung. Die heutige Legende hat keine IDs,
deshalb wurde zwischen aktuellem Diagramm und Legende kein Konflikt gefunden.
Der Export trennt IDs bereits, die Bildschirm-Einfügung noch nicht.
Vorgeschlagen ist eine gemeinsame ID-/Referenzbehandlung für beide Wege.

[Analyse, Inventar und Testplan](svg-contract-analysis.md) ·
[Versionen und Messbericht](reports/svg-contract-analysis-2026-12-11.json).
Der vorstehende Abschnitt beschreibt den Analysestand vom 11. Dezember. Die
Analyse-Matrix verwendete native Python-Ersatzmodule und Browservalidierung; die
anschließende Umsetzung verwendet nun einen echten Pyodide-Vertragstest.

## Umsetzung des SVG-Vertrags (#42)

Die drei bekannten Präsentationsattribute sind mit festen Element-/Enum-Grenzen
freigegeben; SVG-Links, `href`, eingehende `title`, Skripte und unbekannte Angaben
bleiben gesperrt. Namensräume und auflösbare lokale Clip-Bezüge werden geprüft.
Die gemeinsame ID-Hilfsfunktion trennt Diagramm, Legende und weitere Viewer-
Instanzen vor DOM-Einfügung; der Export verwendet dieselbe geprüfte Umschreibung.
Keine Änderung an den Original-Python-Dateien oder ihrer Geometrie.

Der neue Pyodide-Vertragstest prüft 244 Diagramm-/Legendenpaare mit 60 Profilen,
direkte Produzentenproben, Escaping und fehlerhafte Eingaben. Die festen
Ersatzdatei-Hashes werden vor Ausführung geprüft, auch negativ mit absichtlich
geänderten Bytes. Testdateien bleiben in `build/`; sie gelangen nicht ins Produkt.
Die CI führt den Test mit gepinntem Playwright und Chromium aus.
[Umfang und Ergebnisse](svg-contract-analysis.md#umsetzung-vom-12-dezember-2026).

Der eigenständige Testserver setzt die gleiche relevante Same-origin-/Wasm-CSP
wie die webtrees-Umgebung. Ohne diese Richtlinie verweigert Pyodide 314.0.8 den
Start im heutigen klassischen Worker: Sein Loader prüft `importScripts(data:…)`.
Dies ist ein separater Runtime-/CSP-Befund aus #37, jetzt in #50; #42 verändert weder
Worker-Typ noch Loader. Eine explizite Lösung muss bei der Runtime-Abnahme geprüft
werden, statt den SVG-Vertragstest als CSP-unabhängigen Laufzeitnachweis zu lesen.
