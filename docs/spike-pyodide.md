# Pyodide-Machbarkeitstest (#36 / CFT-37)

> Aktueller Stand (13. Dezember 2026): Die GPL-Freigabe ist veröffentlicht,
> geprüft und im regulären Paket aktiv (#49/#50); der Maintainer-Servertest war
> erfolgreich. Die Hardware-Messreihe #51 ist unabhängig und blockiert nichts. #36 ist abgeschlossen. Datierte ältere
> Abschnitte mit Lizenz-/Aktivierungsblockade dokumentieren historische Tests.
> Siehe [Abstimmung](coordination.md) und [aktuellen Plan](roadmap.md#phase-2-completion-order).

Stand: **7. Dezember 2026**. Technischer Prototyp unter
`build/spike-pyodide/`; im damaligen Stand gehörten weder Laufzeit noch
Ersatzmodule zum Modulpaket. Die Einbindung vom 8. Dezember ist separat im
[aktuellen Bericht](runtime-integration.md) beschrieben.
Die Messergebnisse sind unter
[`tests/reports/pyodide-spike-2026-12-07.json`](../tests/reports/pyodide-spike-2026-12-07.json)
festgehalten. Während des Tests wurden #9, #10 und #12–#14 nicht begonnen.
Planungsstand nach dem Test: E-7 ist für P entschieden; #9 entfällt und
#12–#14/#23 sind durch #37/#38 ersetzt.

## Empfehlung und Entscheidung E-7

**Technische Empfehlung: Variante P weiterverfolgen.** Der unveränderte
Original-Renderer funktioniert im Worker mit beiden Referenzeingaben. Sein
Erhalt spart einen separaten Port von Aufbereitung, Geometrie und Routing.
Ein eigener, speicherbegrenzter Assetpfad mit passenden MIME-Typen ist nötig.
Der zusätzliche Erststart und etwa 13,7 MB unkomprimierte Worker-Transfers
müssen als Produktentscheidung akzeptiert und auf schwacher Hardware geprüft werden.

**E-7 ist am 7. Dezember 2026 vom Maintainer entschieden: ausschließlich
Variante P.** Die Empfehlung ist damit verbindliche Architekturgrundlage.
Veröffentlichung der zusätzlichen GPL-Lizenz, Nachprüfung von Dougs Browser-
Sicherheitsänderungen und ein echtes schwaches Gerät bleiben offene Abnahmepunkte.
Bis Lizenz und Sicherheit geprüft sind, werden keine Ersatzmodule in das Produkt
übernommen. Die Planung ist in #10, #37 und #38 auf Variante P umgestellt.

## Quellen und unveränderte Dateien

| Bestandteil | Getesteter Stand |
|---|---|
| Pyodide | npm `pyodide@314.0.8`, lokal ausgelieferte Laufzeit; Paketangabe MPL-2.0 |
| CFT | `jlmborges/ContextualFamilyTrees`, `c31170180e39a8dad9c0ac0f92847e2b61d234c5`, GPL-2.0-or-later |
| Cairo/Pango-Ersatz | **Gramps-Connect-Module**, keine selbst geschriebenen Ersatzmodule; `dsblank/gramps-connect`, `d78435630b0d255d2c4e299cfd26dbd2a900b479`, derzeit unter der AGPL-Projektlizenz |
| Core 2.2 | webtrees 2.2.6, PHP 8.4.21 / SQLite |
| Core 2.3 | webtrees 2.3.0-dev, `5db0d582aed2cf7c5e72def6efc74f1b6bccef2e`, PHP 8.4.21 / SQLite |

Die Dateien `cft_preprocessing.py` und `cft_cairo_renderer.py` wurden unverändert
geladen. Ihre SHA-256-Werte lauten:

```
cft_preprocessing.py   2fdfe648357aff93192562fb6b348e3cc984f9424ba781a25d5cd547c32bf133
cft_cairo_renderer.py  5aa22ffd32b3735f5734fd047a03f69d3544b72e38e4fc0dd62f19a9ac0f3a20
```

Ein kleiner externer Adapter lädt die PeopleMap, setzt das Übersetzungsmodul
und ruft `compute()`/`paint()` auf. Die Eingaben sind ausdrücklich beide Dateien:

1. `tests/reference/fixtures/sample-people.json` (28 Personen).
2. `tests/reference/fixtures/cft-test-people.json` (9 benötigte Personen aus der
   GEDCOM-Fixture, Ahnenschwund und Fokuskind).

Zusätzlich wurde eine vollständig erfundene, dichte Eingabe mit 510 Personen
und 255 internen Paar-Slots für sechs sichtbare Ahnengenerationen erzeugt.
Die beiden Referenzdateien allein sind bei sechs Generationen überwiegend dünn
besetzt und ersetzen keinen großen Stammbaum.

## Sichtprüfung gegen native Gramps-Bibliotheken

Dieselben Eingaben wurden mit dem gepinnten Renderer und den nativen
Cairo-/Pango-Bibliotheken aus Gramps AIO64 6.0.6 gerendert (Python 3.12.12,
Cairo 1.18.4, Pango 1.56.4). Der Browser verwendet SVG-Aufzeichnung und
Canvas-Textmessung des Gramps-Connect-Ersatzes. Es handelt sich um einen
kontrollierten nativen Renderer-Aufruf, nicht um einen GUI-Export des Gramplets.

[Native Referenz](images/cft-native-reference.png) ·
[Pyodide-Referenz](images/cft-pyodide-reference.png)

Die Stichprobe zeigt dieselben Paarboxen, Kinderglyphen und Kanten. Für die
13 Personen-/Kind-Hit-Regionen der zweiten Eingabe stimmen x/y/Breite/Höhe
mit der nativen Referenz bis zur ermittelten Differenz **0,0 Pixel** überein.
Textmessung, Schriftauflösung und Datumsformat der Fußzeile können abweichen;
das ist keine behauptete Pixelidentität.

Die auffällige Rückwärtsschleife zur Person `I_AUNT` (Berta) erscheint auch im
nativen Original. Sie wurde nicht korrigiert. Diese beiden Bilder und die
zweite Eingabe sind der reproduzierbare Befund für die Abstimmung in #34.

## Reale webtrees-Assetpfade, Streaming und CSP

Ein ausschließlich lokales Testmodul unter den wegwerfbaren Core-Installationen
verweist auf das Prototypverzeichnis. Seine echten `assetUrl()`-Adressen und
`ModuleCustomTrait::getAssetAction()` wurden über HTTP angefragt.

| Prüfung | webtrees 2.2.6 und 2.3.0-dev |
|---|---|
| `.wasm` über Core-Asset-Action | HTTP 200, aber `application/octet-stream` |
| `.mjs` über Core-Asset-Action | ebenfalls `application/octet-stream`; dynamischer Modulimport scheitert |
| `WebAssembly.compileStreaming()` mit Core-Wasm-Antwort | scheitert ausdrücklich am falschen MIME-Typ |
| ArrayBuffer-Fallback | Wasm lässt sich kompilieren; die getestete Pyodide-Ladefolge löst die beiden MIME-Probleme nicht selbst |
| Eigener Chunk-Streamingpfad | `application/wasm` bzw. `application/javascript`; beide Eingaben rendern |
| CSP mit `wasm-unsafe-eval` | Worker und SVG funktionieren ohne CDN und ohne allgemeines `unsafe-eval` |
| CSP ohne Wasm-Freigabe | Start wird blockiert; nach Timeout verständliche Meldung, keine dauerhaft leere Fläche |

Die frühe 406-Antwort ohne Core-Cookies war ein Testaufbau-Befund; die endgültige
Assetprüfung besucht zuerst eine reguläre Core-Seite. Der anschließende
Modulimportfehler bleibt wegen des `.mjs`-MIME-Typs bestehen.

Getestete CSP (auf Seite und Worker):

```
default-src 'self'; script-src 'self' 'wasm-unsafe-eval';
worker-src 'self'; connect-src 'self'; style-src 'self' 'unsafe-inline';
img-src 'self' blob: data:; object-src 'none'
```

Das ist kein Nachweis für beliebige Hoster-CSPs. Siehe die
[MDN-Erklärung zu script-src und Wasm](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Content-Security-Policy/script-src).
Eine spätere Assetroute muss Zugriff auf feste, erlaubte Ressourcen beschränken,
MIME/Cache-Header setzen und Dateiinhalte tatsächlich stückweise ausgeben.
Der experimentelle Router ist kein fertiger Produkt-Endpunkt aus #10.

Die volle Core-Asset-Anfrage erreichte im lokalen PHP-SAPI etwa 30 MiB (2.2)
bzw. 32 MiB (2.3) Spitzenbelegung bei der 9,6-MB-Wasm-Datei. Der explizite
64-KiB-/Flush-Streamingpfad liegt bei rund 2 MiB. Das sind PHP-Messwerte des
Testaufbaus, keine RAM-Garantie für beliebige Webserver oder Kompression.

## Laufzeit und Speicher

Windows, Intel Core Ultra 7 155H (16 Kerne / 22 Threads), 15,4 GiB RAM,
Edge 158.0.4370.45, headless, lokale HTTP-Verbindung ohne Transferkompression.
Je Konfiguration **eine Stichprobe**, keine statistische Leistungszusage.
Für jede Kaltmessung wurde ein eigener leerer Browserprofilordner verwendet;
Warmmessung = neue Seite/neuer Worker im selben Profil mit gefülltem HTTP-Cache.

| Eingabe | Ahnen-G. | Erstes SVG, kalt | Erstes SVG, warm | Wurzelwechsel im laufenden Worker |
|---|---:|---:|---:|---:|
| sample-people | 2 | 1,70 s | 1,33 s | ca. 22 ms |
| sample-people | 6 | 1,82 s | 1,49 s | ca. 25 ms |
| cft-test-people | 2 | 1,69 s | 1,41 s | ca. 13 ms |
| cft-test-people | 6 | 2,10 s | 1,68 s | ca. 31 ms |

Die exakten Messwerte einschließlich Renderzeiten stehen in der JSON-Datei.
Ein kalter Worker überträgt rund 13,69 MB einschließlich Laufzeit/Quelltexten
und Resource-Timing-Overhead; beim warmen Worker lagen diese Transfers bei 0.
Der Warmlauf muss die Python-Laufzeit dennoch initialisieren. Der Wasm-Heap
beträgt 30 MiB; dies ist ausdrücklich **nicht** der gesamte Browser-Speicher.

Der dichte Sechs-Generationen-Fall benötigte lokal etwa 2,37 s bis zum SVG,
davon 424 ms für Aufbereitung/Zeichnen, mit 36 MiB Wasm-Heap. Ein 50-ms-Timer
auf der Seite lief währenddessen weiter; der größte gemessene Abstand war
90 ms. SVG-/Hit-Regionen-Aufbau auf dem Hauptthread bleibt ein Prüfpunkt für
das spätere Interaktionspaket.

Ein zusätzlicher CDP-Test mit sechsfachem CPU-Drosselfaktor liegt separat in
den Messdaten. **Ein wirklich altes oder schwaches Zweitgerät wurde nicht
getestet.** Drosselung ist kein Ersatz dafür; Browser-/Worker-Last lässt sich
damit nicht auf ein bestimmtes Gerät abbilden. Dieser Abnahmepunkt bleibt offen.

## Übersetzung, Interaktion und Export

Das Ersetzen von `cft_cairo_renderer._` vor `paint()` reicht aus. Im Prototyp
wurden `b.`/`d.`, beide Titelvorlagen, der Fokuskind-Hinweis und „Generated on“
übersetzt. Die zuvor englischen Texte waren fehlende Wörterbucheinträge, kein
fehlender Hook. Datumsformatierung ist vom Übersetzen der Vorlagen getrennt.

Unveränderte Hit-Regionen tragen Personenkennung und Rechteckkoordinaten.
Darüber liegt eine JavaScript-Schicht: Klick/Enter öffnet Details, Doppelklick
kann eine andere vorhandene Wurzel wählen; sichtbare SVG-Elemente lassen sich
ohne Eingriff in die Originaldatei fokussieren. Ein per Tastatur erreichbares Orts-Icon wurde in dieser Schicht als
Platzhalter getestet. Es erklärt ausdrücklich, dass die Fixture keine Ortsdaten
enthält. Die eigentliche Ortsanzeige braucht erst die erlaubten Ortsdaten aus
dem Server; produktive Interaktion wurde nicht vorweggenommen.

SVG wurde direkt gespeichert und PNG erfolgreich über Canvas erzeugt.
Der verwendete Cairo-Ersatz besitzt keinen Vektor-PDF-Export. Mögliche Wege
sind Browser-Druck des SVG, ein eigener SVG-zu-PDF-Export oder eine spätere
Erweiterung des Ersatzes. Native Referenz-PDFs belegen nur den Cairo-Originalweg,
nicht einen bereits funktionierenden Browser-PDF-Export des Moduls.

## Lizenz, Sicherheitsrunde und erneute Abnahme

Doug hat laut Übergabe die zusätzliche GPL-3.0-or-later-Freigabe zugesagt.
Bei der Prüfung am 7. Dezember zeigte das Repository unter
`8dec97119df4057ced84ec4766e42924708c13fd` weiterhin AGPL im Haupt-LICENSE
und keine gesonderte GPL-Datei für diese Ersatzmodule. Die Zusage wird daher
als **„zugesagt, Veröffentlichung ausstehend“** dokumentiert.

Die getesteten Ersatzmodule bleiben an `d784356…` gepinnt. Der aktuelle
Gramps-Connect-Stand enthält bereits weitere Sicherheitsarbeiten und Änderungen
am Browser-Worker; daraus folgt keine Bestätigung, dass Dougs Runde abgeschlossen
ist. Insbesondere Loader, Worker-Abschottung, CSP und Ersatzmodul-Schnittstellen
müssen nach Veröffentlichung erneut geprüft werden. Der Worker verbessert die
UI-Reaktionsfähigkeit, ist jedoch keine eigenständige Sicherheitsgarantie für
beliebigen Python-Code.

Für eine Übernahme sind zusätzliche GPL-Freigabe und Quellenhinweise zu sichern.
Alternativ wäre eine eigene Ersatzimplementierung grob mit 5–10 Entwicklungstagen
zuzüglich Schrift-/Unicode-, Geometrie- und Exporttests anzusetzen; das ist eine
Planungsschätzung, kein gemessener Aufwand. AGPL-Übernahme wäre eine bewusste
Lizenzentscheidung mit Netzwerk-Quelltextpflichten; siehe die
[GNU-FAQ zu GPL/AGPL-Kombinationen](https://www.gnu.org/licenses/gpl-faq.html#AGPLGPL).
Die zugesagte Zusatzfreigabe macht einen eigenen Nachbau derzeit nicht sinnvoll.

Nächste Schritte: Veröffentlichung und Abschlussmeldung von Doug prüfen,
relevante Änderungen diffen und Prototyp nachtesten, schwaches Gerät ergänzen,
dann die verbleibende technische Abnahme in #36 abschließen. E-7 ist bereits
entschieden und die abhängigen Issues sind angepasst; #36 bleibt für die genannten
Nachprüfungen offen.
