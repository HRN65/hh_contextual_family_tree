# Lokale Pyodide-Einbindung (#37) und Übersetzungen (#18)

> Aktueller Stand (13. Dezember 2026): Die GPL-Freigabe ist veröffentlicht,
> geprüft und im regulären Paket aktiv (#49/#50); der Maintainer-Servertest war
> erfolgreich. Die Hardware-Messreihe #51 ist unabhängig und blockiert nichts. #36 ist abgeschlossen. Datierte ältere
> Abschnitte mit Lizenz-/Aktivierungsblockade dokumentieren historische Tests.
> Siehe [Abstimmung](coordination.md) und [aktuellen Plan](roadmap.md#phase-2-completion-order).

Stand: 13. Dezember 2026. **#49/#50 sind lokal umgesetzt und geprüft; das reguläre
Paket aktiviert den Renderer.** #37 ist als Runtime-Grundlage abgeschlossen.
Die Messung auf echter älterer/schwacher Hardware bleibt in #51 offen.
Frühere datierte Prüfabschnitte unten beschreiben den damaligen Stand.

## Was lässt sich auf einem eigenen Testserver prüfen?

Das vollständige Modul-ZIP enthält jetzt Pyodide, die gepinnten CFT-Quellen,
Worker-Adapter und die drei freigegebenen GPL-Cairo/Pango-Stand-ins samt
Lizenz-/Herkunftstexten. Keine Testdateien nachinstallieren und keine Manifeste
manuell verändern. `renderer_ready` ist im regulären Paket `true`.

- Diagramm-Menü, Personen-/Partnerauswahl, Herkunftsfamilien-Hinweis und
  Generationen; die Wurzelfamilie wird zusätzlich zu den Vorfahrengenerationen angezeigt.
- Deutsche/englische Oberfläche, Details, Navigation, Legende, SVG-/PNG-Export und Druckansicht.
- Lokale Runtime mit gzip/Brotli, MIME-Typen und Cache; Wurzelwechsel verwenden denselben Worker.
- Verständliche Fehlerzustände bei blockiertem Worker/Wasm, Abbruch, Timeout und Wiederholung.

Den **vollständigen Modulordner** nach `modules_v4/hh_contextual_family_tree/`
übertragen: `src/`, `resources/` einschließlich `runtime/`, `module.php`,
`autoload.php`, `latest-version.txt`, `LICENSE`, `composer.json` und `README.md`.
`build/`, `tests/`, `node_modules/` und Entwicklungspakete gehören nicht auf den Server.
`python scripts/package-module.py` erstellt das vollständige Installations-ZIP.
Release [2.2.6.0](https://github.com/hartenthaler/hh_contextual_family_tree/releases/tag/v2.2.6.0)
ist veröffentlicht; dessen Archiv und Prüfsumme bleiben unverändert.

## Paket und Auslieferung

`scripts/package-runtime.py` prüft die npm-SHA-512-Integrität von Pyodide 314.0.8
und die SHA-256-Werte beider Originaldateien aus CFT 0.9.3 `c1772e8…`.
Die Originaldateien bleiben unverändert. Pyodide-MPL-, Python-3.14.2- und
CFT-Lizenztexte sowie Paketmetadaten stehen in `resources/runtime/licenses/`.
`NOTICE.md` nennt Quellen und Zuordnung. Optionale Pyodide-Wheels gehören nicht
zur Auslieferung und werden von dieser Integration nicht geladen.

| Umfang | Lokaler Stand, gerundet |
|---|---:|
| Runtime-Dateien unkomprimiert | 13,71 MB |
| Auslieferbare gzip-Varianten | 6,38 MB |
| Auslieferbare Brotli-Varianten | 5,51 MB |
| Ganzes Entwicklungs-ZIP | 18,4 MB |
| Entpacktes Modul mit allen Varianten | 25,9 MB |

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
Core in 64-KiB-Blöcken ausgegeben. Bei Identity wird seit der Korrektur zu #62
kein Content-Encoding-Header gesetzt; br/gzip benennen die tatsächlich
ausgelieferte Kodierung. Der frühere leere Header konnte die Verarbeitung
hinter komprimierenden Proxys stören. Siehe [Laufzeitdiagnose](runtime-diagnostics.md).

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

Die Lizenzblockade ist damit beseitigt. #49 paketiert jetzt diese drei Dateien
mit neuen Prüfsummen, komprimierten Varianten und LICENSE/README/Herkunft.
`scripts/runtime-bindings.json` und der SVG-Vertrag pinnen denselben GPL-Stand;
der Paketbauer prüft die erlaubten Quellen und lehnt zusätzliche Python-Module
oder Test-Manifeste ab. Nach der Runtime-Abnahme aus #50 ist
`renderer_ready` im regulären Paket aktiviert (13. Dezember).

Upstream `738af1a0b924edf196b4bd87ea477e1e4b666efc` schützt Gramps Connects
Gramplet-Ausgabe mit DOMPurify und begrenzten Bildquellen. Die drei Ersatzdateien
sind davon nicht betroffen. Unsere eigene SVG-Prüfung bleibt strenger:
`image`, `href` und `xlink:href` werden vollständig abgelehnt, ebenso Scripts,
Ereignisattribute und fremde Ressourcen. Keine Freigabe von data:- oder
Same-origin-Bildern erforderlich. Runtime-/Sicherheitsnachtests einschließlich
Worker/CSP und des intermittierenden `adapter.py`-HTTP-500 liegen in #50.
Echte schwache Hardware wird unabhängig in #51 geprüft; #36 ist abgeschlossen.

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

## Paketnachtest #49 (12. Dezember 2026)

Das ZIP enthält ausschließlich die drei freigegebenen Stand-ins und die
zugehörigen Lizenz-/Herkunftstexte; keine GLib-, orjson-, Gramplet- oder sonstigen
AGPL-Anwendungsdateien. Der Worker erzeugt die leeren `gi`-Paketinitialisierer
selbst. Der Offline-Build verwendet dieselben geprüften Downloads.

Auf beiden markierten lokalen Core-Installationen wurde das ZIP entpackt und
nur dessen Manifest für den isolierten Test aktiviert. Das Installationsskript
kopiert keine Ersatzdateien mehr nach: Es prüft die bereits paketierten GPL-Bytes.
Die anschließenden Render-/Kompressions-/Cache-Tests in DE/EN bestanden auf 2.2
und 2.3. Kalt: je 5.511.761 Runtime-Transferbytes; warm: 0. Das sind lokale
Stichproben, keine Abnahme von CSP-Unabhängigkeit oder schwacher Hardware.

Die Core-Suiten bestehen mit 62 Tests und 962/957 Assertions (2.3: ein Aura-Skip),
PHPStan Level 8 auf beiden Cores sowie acht Runtime-/Pakettests. Der echte
Pyodide-Vertrag besteht mit 248 Paaren, 60 Profilen und 25 negativen SVG-Proben.
Der [Bericht](reports/gpl-bindings-2026-12-12.json) hält Paket- und Testgrenzen fest.
#49 bleibt für die endgültige Aktivierung und deren Produktnachtest von #50 abhängig.

Beim späteren Oberflächen-Nachtest zu #48 trat auf der lokalen 2.3-Installation
auch für `pyodide.asm.wasm` einmal HTTP 500 auf. Die gesonderte DE/EN-Prüfung der
Core-Begriffe bestand; der Runtime-/HTTP-Befund bleibt ausdrücklich Teil von #50.
Der normale Browser-Test zeichnet bei weiteren 5xx-Antworten die Fehlerantwort
im ignorierten Diagnoseverzeichnis auf. Keine Aussage über die Ursache.

## Runtime-/Sicherheitsabnahme #50 (13. Dezember 2026)

### Modul-Worker und CSP

Die bisherige klassische Worker-Einbindung wurde durch `new Worker(...,
{type: 'module'})` und den lokalen ES-Modul-Loader `pyodide.mjs` aus demselben
integritätsgeprüften npm-Archiv ersetzt. Das entspricht der
[Pyodide-314.0.8-Dokumentation](https://pyodide.org/en/314.0.8/usage/webworker.html).
Der klassische Loader wird nicht mehr ausgeliefert. Die Anwendung nimmt weiterhin
nur die freigegebene PeopleMap und feste Optionen entgegen, keinen Python-Quelltext.

Vor dem Python-Start kompiliert der Worker ein festes leeres Wasm-Modul. Bei
fehlendem oder von der CSP gesperrtem Wasm meldet er sofort den bestehenden
Runtime-Fehler, statt in Pyodides Initialisierung bis zum Timeout zu hängen.
Wiederholen erstellt einen neuen Worker; es gibt keinen weniger geschützten Rückfall.

Die Richtlinie des Worker-Endpunkts bleibt unverändert:
`default-src 'none'; script-src 'self' 'wasm-unsafe-eval'; connect-src 'self'; worker-src 'none'`.
Beide echten Cores liefern sie. Das Dokument behält seine Core-CSP; weder eine
pauschale Freigabe von eval/data: noch ein CDN wird benötigt. Der vollständige
SVG-Vertragstest läuft zusätzlich ohne CSP und besteht mit 248 Paaren, 60 Profilen
und 31 negativen Proben. Damit hängt das Modul nicht mehr von der blockierten
`importScripts(data:...)`-Erkennungsprobe ab.

### Upstream-Sicherheitsprüfung

Commit `738af1a0b924edf196b4bd87ea477e1e4b666efc` ändert die Gramps-Connect-
Gramplet-Oberfläche, Chart-Ausgabe, Worker-Kommunikation und Typdefinitionen,
keine der drei freigegebenen Stand-in-Dateien. Die dortige DOMPurify-Lösung
und Token-Kommunikation werden nicht in dieses Modul übernommen. Hier gelangen
Diagramm und Legende durch die eigene SVG-Allow-List; Details verwenden
Textknoten, feste Kennungen und geprüfte lokale URLs. Der Worker erhält keine
Popover-/Orts-Zusatzdaten, Tokens oder beliebigen Quelltext. Namen und Annotationen
werden im Vertragstest als Text inklusive Sonderzeichen und RTL-Schrift geprüft.

Bilder, Links, href/xlink:href, Scripts, fremde Namensräume und Ressourcen bleiben
vollständig gesperrt. Die negativen Tests umfassen externe, Same-origin- und
data:-Bilder sowie XLink-Varianten; diese werden auch für das gebaute Paket geprüft.
Nur der Legendenzustand wird lokal gespeichert, keine Genealogie. Die vorhandenen
Core-Datenschutzprüfungen bleiben unverändert und werden erneut ausgeführt.

### Ursache des intermittierenden HTTP 500

Der Fehler wurde auf dem markierten 2.3-Testserver mit erzwungener Core-
Hintergrundbereinigung reproduziert: Ohne PHP-fileinfo liefert die Runtime-Route
HTTP 500 (`Class finfo not found` in der Dateisystem-Erzeugung von DoHousekeeping).
Die Core-Middleware startet normalerweise zufällig bei etwa jeder 250. GET-Anfrage;
daher traf es unterschiedliche Assets. Mit aktivierter Erweiterung liefert
identische erzwungene Bereinigung HTTP 200 und exakt die gepinnten Asset-Bytes.
Der Test-Eingriff liegt nur unter build/; der Core und der Asset-Handler bleiben
unverändert. `tests/server-preflight.php` verhindert den Startnachweis mit fehlenden
Erweiterungen, CI benennt fileinfo ausdrücklich. Eine Startserie verifiziert
zusätzlich 18 Asset-Anfragen je Core mit identity/gzip/Brotli und SHA-256.

### Abnahmeumfang und Grenzen

Echte lokale webtrees-2.2.6-/2.3-dev-Installationen unter PHP 8.4.21 und Edge
158.0.4370.61: kalter/warmer Start, DE/EN, zehn Wurzelwechsel, Verlauf, veraltete
Antwort, Seitenwechsel, Abbruch, Netzwerkfehler, gesperrter Worker, gesperrtes Wasm,
Timeout und Wiederholung. Legende, SVG-/PNG-Export 1×/2×/4× und Druckansicht wurden
mit unverändertem Originalrenderer geprüft. Die abschließende Produktprüfung
entpackt das reguläre ZIP ohne Testaktivierung. #51 bleibt offen; diese lokale
Abnahme ersetzt keine Messung auf schwacher Hardware und keine Zertifizierung
aller Browser oder Serverkonfigurationen.

[Prüfbericht](reports/runtime-acceptance-2026-12-13.json).

## Paketbereinigung nach 2.2.6.0

`resources/runtime/adapter.py` ist die einzige bearbeitbare Adapterquelle.
Die frühere CRLF-Doppelkopie `resources/python/adapter.py` wurde entfernt;
Runtime-Build und Tests verwenden die Runtime-Quelle. Änderungen daran müssen
weiterhin über den Runtime-Build in Manifest und Kompressionsvarianten übernommen
werden. Der Worker wird aus `resources/js/cft-worker.js` gebaut, aber ausschließlich
als `resources/runtime/cft-worker.js` mit seinen Manifest-Repräsentationen paketiert.

`scripts/package_contents.py` bestimmt das Produktinventar aus dem Moduleinstieg,
den referenzierten lokalen PHP-Klassen, Views und literalen Asset-Verweisen sowie
dem Runtime-Manifest. Nicht geladene JS-Buildquellen bleiben im Repository, gelangen aber nicht ins ZIP.
Der frühere `PeopleMapRequest` wurde aus `src/` entfernt; seine Transportlogik
liegt ausschließlich in `tests/support/ReaderRequest.php`. Diese Test-Hilfe hat
keine Übersetzungsaufrufe und wird weder paketiert noch als Route registriert.
Die Erkennung ist auf die vorhandenen literalen Verweise zugeschnitten; neue
reflektive oder dynamisch zusammengesetzte Abhängigkeiten müssen ausdrücklich
berücksichtigt werden. Sie ersetzt keine allgemeine PHP-Datenflussanalyse.

Metadaten, Lizenz-/Herkunftstexte und editierbare Übersetzungskataloge sind bewusst
aufgeführte notwendige Begleitdateien. Alle Runtime-Dateien und Kompressionsvarianten
werden gegen Manifest-Größe und SHA-256 geprüft. Unbekannte Runtime-Dateien sowie
zusätzliche, fehlende oder doppelte ZIP-Einträge führen zum Buildfehler.
Der bestehende Runtime-Test in der CI prüft diesen Paketvertrag, einschließlich
negativer Beispiele für unreferenzierte Dateien.

Diese Bereinigung bereitet das nächste Paket vor und ersetzt nicht das bereits
veröffentlichte Release 2.2.6.0. Es wurde kein neues Release erstellt.
