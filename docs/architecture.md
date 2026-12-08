# Entwurfskonzept: hh_contextual_family_tree

Stand: 0.5, 8. Dezember 2026. Redaktionell übertragen aus Claudes Konzept v0.1
vom 5. Dezember 2026. Aktualisiert um den
angelegten Fork und die [Analyse bestehender Diagramm-Module](reference-modules.md).
Dieses Dokument beschreibt die Architektur. Modulgerüst, Datumsnormalisierung,
Wurzelauswahl und zugriffsgeprüfter TreeReader sind umgesetzt;
ChartPage und Diagramm-Menü sind ebenfalls umgesetzt. Der Datenendpunkt ist mit #10 umgesetzt; produktive Darstellung folgt.
0.3: Generationen-Offsets geklärt, Renderer-Alternative P aus der
[Gramps-Connect-Analyse](gramps-connect-analysis.md) aufgenommen.
0.4: E-7 verbindlich für ausschließlich Variante P entschieden.

Die lokale Einbindung aus #37 ist vorbereitet: paketierte Runtime/Originale,
verhandelte Kompression, Worker, SVG-Prüfung und übersetzte Lade-/Fehlerzustände.
Die reguläre Renderer-Freigabe bleibt ausgeschaltet, bis Lizenz/Sicherheit der
Ersatzmodule geprüft sind. Aktueller Umfang und Installation stehen unter
[Runtime-Einbindung](runtime-integration.md); #18 ist umgesetzt.

## Aufbau und Datenfluss: Variante P

`ChartPage` (#11) liefert die HTML-Seite mit Auswahlformular und Werkzeugleiste.
Der getrennte `ChartData`-Endpunkt (#10) liefert `cft-chart-data/1` mit
`cft-people-map/1` plus Popover- und Ortsdaten, keine berechnete Scene:

1. Baum, Modul, Person, optionale Familie und Generationen validieren.
2. `TreeReader::rootFamilies()` ermittelt zulässige Wurzel, Auswahl und Fokuskind.
3. Der Reader liest ausschließlich benötigte, zulässige Personen, Familien, Links und Fakten.
4. `ChartData` ergänzt ausschließlich erlaubte Detail-/Ortsdaten, Referenzjahr und Warnungen.
5. Ein Web Worker adaptiert die PeopleMap und führt das gepinnte unveränderte
   Python-Original `compute()` und `paint()` mit lokalem Pyodide aus (#37).
6. Original-SVG und Hit-Regionen gehen an den Browser. JavaScript ergänzt
   Interaktion (#38), Viewport (#15), Legende (#16) und Export (#17).

Routen: `/tree/{tree}/cft/{xref}` und `/tree/{tree}/cft-data/{xref}`,
mit `family` und `generations`. Beide prüfen Zugriff unabhängig; die JSON-Antwort
erhält eine private Cache-Policy. Alle Daten werden **vor** dem Worker geprüft.
Kein eigener PHP-Preprocessor und kein JavaScript-Port von Layout, SVG oder Routing.

## Serverklassen und Antwortvertrag

| Bereich | Aufgabe |
|---|---|
| Modul | Custom-/Chart-Interfaces, später Config-, Global- und Tab-Integration |
| HTTP | `Http/ChartPage`, `Http/ChartData`: Eingaben, Zugriff, Fehler, HTML/JSON |
| Daten | `TreeReader`, `PeopleMap`, `CftDate`: begrenztes Lesen und Datumsnormalisierung |
| Details | Erlaubte Popover-/Ortsdaten über stabile Kennungen mit der PeopleMap verbinden |
| Datenschutz | `VisibilityPolicy`: Core-Prüfpfade einschließlich Namen, Fakten und Beziehungen |
| Assets | Feste erlaubte lokale Dateien, passende `.wasm`-/`.mjs`-MIME-Typen und Chunk-Streaming |

`CftDate` bewahrt Modifikatoren und Originalangaben; Kalender werden über webtrees
normalisiert. Der [Reader-Vertrag](tree-reader.md) bleibt bestehen. Schema,
Antwortversion, Details, Warnungen, Grenzen und Beispiele sind im [Endpunktvertrag](chart-data.md) festgelegt.
Die PeopleMap ist die Referenzeingabe, nicht die berechnete Geometrie. Popover-
und Ortsdaten sind Zusatzdaten für die UI und müssen nicht in `compute()` eingehen.

Verborgene Ereignisse, Kennungen, Kinderzahlen und Familienstrukturen gelangen
auch nicht „nur für das Layout“ zum Browser. Private Platzhalter sind nur zulässig,
wenn webtrees die betreffende Existenz bzw. Beziehung sichtbar machen darf.
Angezeigte aufgezeichnete Daten bleiben von geometrischen Schätzungen getrennt.

## Original-Renderer im Worker (#37 / CFT-38)

Pyodide, CFT und Cairo/Pango-Ersatz werden lokal ausgeliefert, versioniert und
mit Prüfsummen, Lizenzen und Quellenhinweisen gepinnt. Keine CDN-Pflicht.
Der Worker erhält die geprüfte Eingabe und kontrollierte Optionen/Übersetzungen.
Er liefert SVG plus stabile Personen-/Kind-Hit-Regionen; Rückgaben werden vor
DOM-Übernahme validiert. Übersetzung erfolgt über den vorhandenen `_`-Hook.

Die Wurzel ist intern Generation 1. Für G sichtbare Ahnengenerationen erhalten
Reader und `compute()` G+2; die Original-Scene verwendet G+1 sichtbare Ebenen.
Die `2^(G+2)−1` internen Slots entstehen im Original, nicht im Server-Endpunkt.
Siehe [Generationenzählung](porting-notes.md#3-generationenzählung).

E-8: Das Paket enthält die Pyodide-Laufzeit einschließlich vorkomprimierter
`.br`-/`.gz`-Varianten großer Assets. Die Route verhandelt `Accept-Encoding`,
setzt `Content-Encoding`, `Vary` und Cache-Header und bietet unkomprimierten
Rückfall. Paketgröße und gemessene kalte Transfergröße folgen mit #37 im README.

Fortschritt, Abbruch, Wiederholung und verständliche CSP-/Wasm-/Timeout-Fehler
sind Teil der Einbindung. Veraltete Worker-Ergebnisse dürfen bei Wurzelwechsel
keine neue Ansicht überschreiben. Ein Worker hält die UI bedienbar, ersetzt aber
keine Prüfung von Loader, CSP, Dateien und übergebenen Daten.

Der [Machbarkeitstest](spike-pyodide.md) belegt Original-SVG, Hit-Regionen,
Übersetzung und lokale Auslieferung in beiden Cores. Seine Lizenz-/Sicherheits-
nachprüfung und der Test auf einem echten schwachen Gerät bleiben offen (#36).
E-7 ist trotzdem entschieden. Ersatzmodule erst nach veröffentlichter GPL-
Zusatzfreigabe und Sicherheitsprüfung in das Produkt übernehmen.

## Client und Arbeitsteilung

| Paket | Aufgabe |
|---|---|
| #37 / CFT-38 | Lokale Laufzeit, Assetpfad, Worker, Original-SVG/Hit-Regionen, Fehler und Referenztests |
| #38 / CFT-39 | Hit-Regionen zu erlaubten Details zuordnen; Popover, Tastatur-/Touch-Aktionen und Orts-Anknüpfung |
| #15 | Zoom, Pan, Einpassen, Vollbild sowie URL/History und Navigation auf dem Original-SVG |
| #16 | Legende mit den Glyphen und Konventionen des Originals |
| #17 | Vollständiges Original-SVG unabhängig vom Viewport exportieren, optionale Legende |
| #21 | Orts-Icon und vollständiges Orts-Popup auf Basis erlaubter Ortsdaten |
| #25 | PNG aus SVG/Canvas; PDF zunächst über Browser-Druck prüfen, eigener PDF-Export nur bei Bedarf |

Klick/Enter öffnet das Popover; Doppelklick, Shift+Enter und „Als Wurzel“ nutzen
die sichere Wurzelauswahl und Navigation aus #15. Bei mehreren Partnern bleibt
eine Auswahl möglich. Kind-Hit-Regionen sind nur bei zulässiger Sichtbarkeit aktiv.
Orts-Icons müssen mit Tastatur und Touch erreichbar sein, nicht nur bei Hover.
UI-Overlays und Fokusrahmen bleiben vom exportierbaren Original-SVG getrennt.

## Folgen von E-7

#9 entfällt. #12–#14 und #23 werden als überholte Port-Pakete geschlossen und
durch #37/#38 ersetzt. #10 liefert PeopleMap plus Details; #15–#17 bleiben.
Der Python-Referenz-Harness und beide Fixtures bleiben als Regressionstests
für Eingabe, Original-Ausführung und Upstream-Wechsel erhalten; der Vergleich
mit einem PHP-Preprocessor entfällt. Routingfehler des Originals werden mit
Referenzfällen abgesichert und mit dem Autor geklärt, nicht durch einen zweiten
lokalen Algorithmus ersetzt.

## Einstellungen und Einbindung

Admin-Vorgaben und Nutzerpräferenzen sind getrennt: Generationen, Daten, Alter,
weitere Ehen, Farben, Höchstalter, Zeitmaßstab, Titel und Footer. Gäste verwenden
Admin-Vorgaben. Datenschutzoptionen lassen sich durch Nutzer nicht lockern.
Genealogiedaten verbleiben standardmäßig im Arbeitsspeicher, nicht dauerhaft in IndexedDB.

Zuerst werden Chart-Menü und Personenbox-Menü über die vorhandenen Core-
Schnittstellen umgesetzt. Der Familienseiten-Button über GlobalInterface und
JavaScript ist ein zu prüfender Integrationsweg, keine bewiesene Core-Garantie.
Route, Familienzugriff, Theme-Selektor und Verhalten auf Fehlerseiten sind zu testen.
Ein Vorschlag für einen Core-Hook wird parallel vorbereitet; seine Übermittlung
ist ein eigener späterer Arbeitsschritt. Der Personentab lädt Daten verzögert.

## Tests, Risiken und Arbeitspakete

Siehe [Testkonzept](testing.md). Besonders wichtig sind Referenzgleichheit,
geschützte Verknüpfungen, Datumsmodifikatoren, Rendering unter mehreren Themes,
SVG-Export und Laufzeiten unter realistischen Datenmengen.

Der Algorithmus des Originals ist die fachliche Referenz, kein austauschbares
Graphviz- oder Force-Layout. Upstream-Änderungen werden gegen den gepinnten
Stand geprüft. Textmessung, dichte Kanten und Familienseiten-Integration werden
eigens getestet. Daten-Caches müssten nach Nutzer, Baum, Rechten und Datenstand
getrennt werden; eine solche Zwischenspeicherung ist noch nicht implementiert.

Die [Roadmap](roadmap.md) hält Phasen, ersetzte Port-Pakete und die neuen
Pyodide-/Interaktionspakete nach der Entscheidung E-7 fest.
CFT-27/F-07 ist bewusst entfallen.
