# Entwurfskonzept: hh_contextual_family_tree

Stand: 0.3, 6. Dezember 2026. Redaktionell übertragen aus Claudes Konzept v0.1
vom 5. Dezember 2026. Aktualisiert um die Eigenständigkeit des Moduls, den
angelegten Fork und die [Analyse bestehender Diagramm-Module](reference-modules.md).
Dieses Dokument beschreibt die Architektur. Modulgerüst, Datumsnormalisierung,
Wurzelauswahl und zugriffsgeprüfter TreeReader sind umgesetzt;
Aufbereitung, öffentliche Routen und Darstellung folgen in späteren Paketen.
0.3: Generationen-Offsets geklärt, Renderer-Alternative P aus der
[Gramps-Connect-Analyse](gramps-connect-analysis.md) aufgenommen (Entscheidung E-7 offen).

## Aufbau und Datenfluss

`ChartPage` liefert die HTML-Seite mit Formular und SVG-Fläche. Ein getrenntes
`ChartData` liefert eine versionierte, zugriffsgeprüfte Scene als JSON:

1. Baum, Modul, Person, optionale Familie und Generationen validieren.
2. `TreeReader::rootFamilies()` ermittelt Wurzel, Auswahlliste und gegebenenfalls Fokuskind.
3. `TreeReader` liest nur benötigte, zulässige Personen, Familien, Links und Fakten.
4. `Preprocessor` überträgt `compute()` und erzeugt Paar-Slots und Aufbereitungswerte.
5. `Scene` serialisiert ausschließlich erlaubte Anzeige- und Popup-Daten.
6. Der Browser berechnet CFT-Geometrie und zeichnet SVG; Zoom und Pan benötigen keinen neuen Datenrequest.

Die vorgesehenen Routen sind `/tree/{tree}/cft/{xref}` und
`/tree/{tree}/cft-data/{xref}`, jeweils mit `family` und `generations` als Parametern.
Beide Endpunkte prüfen Zugriff unabhängig; JSON erhält eine private Cache-Policy.
Keine Pflichtabhängigkeit von Sammelbehälter, anderen Modulen, Graphviz oder einem CDN.

## Serverklassen

| Bereich | Geplante Klassen und Aufgabe |
|---|---|
| Modul | `ContextualFamilyTreeModule`: Custom-, Chart-, später Config-, Global- und Tab-Interfaces |
| HTTP | `Http/ChartPage`, `Http/ChartData`: Eingaben, Zugriff, Fehler, HTML/JSON |
| Daten | `Data/TreeReader`, `PeopleMap`, `CftDate`: begrenztes Lesen und Datumsnormalisierung |
| Aufbereitung | `Data/Preprocessor`, `Scene`, unveränderliche Parameter |
| Datenschutz | `Privacy/VisibilityPolicy`: Core-Prüfpfade einschließlich Namen und Beziehungen bündeln |
| Integration | `Integration/FamilyPageButton`: defensiver Familienseiten-Einstieg |

`CftDate` bewahrt `exact`, `before`, `after`, `range` und `estimated` sowie die
Originalangabe. Kalender werden über die Datumsdienste von webtrees normalisiert.
Aufbereitete Schätzjahre dienen nur der Geometrie, nie der Anzeige als Erfassung.
Der implementierte [Reader-Vertrag](tree-reader.md) beschreibt Kalender,
Ersatzdaten, Wurzelauswahl und die konservative Filterung geschützter Familien.

`Preprocessor` behält nachvollziehbare Gegenstücke zu `person_fields`,
`child_status`, `child_life_age`, `adjust_spouses`, `other_marriages` und
`couple_marriage`. Python- und PHP-Ausgabe werden auf derselben PeopleMap verglichen.
Bei mehrdeutiger Kinderzuordnung entfällt die betroffene Kante mit einer zulässigen
Warnung, statt das gesamte Diagramm abzubrechen.

Die Wurzel ist intern Generation 1; sichtbare Ahnen und zusätzliche Ankerdaten
werden getrennt gezählt. Geklärt am Original und an Gramps Connect: Reader und
`compute()` erhalten `G+2`, die Scene `visible_generations = G+1`, es entstehen
`2^(G+2)−1` Slots ([Portierungshinweise](porting-notes.md) §3).

## Scene und Zuordnung zum Original

Die Scene enthält `version`, `tree`, `reference_year`, `visible_generations`,
`root` (Familie/Fokuskind), `couples`, `persons` (Popover/Orte) und `warnings`.
Jedes Paar hat Slot, Generation, Heirats-/Trennungsdaten, Partner und Kinder.
Aufbereitungssicherheit, aufgezeichnete Daten und geschätzte Geometrie bleiben getrennt.

| Original | Scene |
|---|---|
| `id`, `ger` | `slot`, `generation` |
| `cas`, `cas_c`, `cas_status`, `cas_split` | `marriage.year`, `.certainty`, `.status`, `.split_year` |
| `nome_*`, `nasc_*`, `last_*` | `partners.*.name`, `.birth`, `.last` |
| `vivo_h`, `viva_m` | `partners.*.alive` |
| `pai_*`, `mae_*` | zulässige Vater-/Mutterverknüpfung |
| `cas_order_*`, `cas_total_*`, `cas_before_*` | Reihenfolge, Gesamtzahl und frühere Ehen |
| `filhos`, `genero`, `status`, `child_ids` | `children.length`, `.sex`, `.status`, `.xref` |

Verborgene Ereignisse, XREFs und Familienstrukturen gelangen nicht als „nur für
das Layout“ in JSON. Private Platzhalter sind nur zulässig, wenn webtrees die
betreffende Existenz bzw. Beziehung sichtbar machen darf. Ein Schema und
konkrete Beispiele werden mit CFT-10 implementiert.

## Client

| Datei | Aufgabe und Referenz |
|---|---|
| `layout.js` | Slots, normierte Anordnung und Kompaktierung; `layout_for` |
| `couple.js` | Lebensspanne, Heiratsniveau, Kinderanker und Beschriftung |
| `edges.js` | Kanonische Slots, `route`, `arrival_controls` und Ahnenschwund |
| `render.js` | SVG-Gruppen für Paare, Kinder, Kanten und Beschriftungen |
| `viewport.js` | Zoom, Pan, Fit und Touch, unabhängig von der Geometrie |
| `popover.js`, `places.js` | Personeninformationen und Orts-Icon/Popup |
| `legend.js` | dieselben Glyphen und Legende wie im Diagramm |
| `export.js` | SVG, danach PNG/Canvas und geprüftes Vektor-PDF |

Die normierte Rechnung des Originals mit y nach oben bleibt erhalten; Spiegelung
erfolgt erst im SVG. Textbreiten werden über ein Mess-SVG ermittelt und pro Text,
Schrift und Größe wiederverwendet. Renderer und Viewport bleiben getrennt, damit
ein Export unabhängig vom Zoom auf der vollständigen Scene aufbauen kann.

Klick öffnet das Personen-Popover, Doppelklick wechselt die Wurzel mit neuer URL.
Enter öffnet das Popover, Shift+Enter wechselt die Wurzel. Orts-Icons müssen auch
per Tastatur und Touch erreichbar sein, nicht nur bei Hover. Detail- und Export-
Ansichten verwenden denselben erlaubten Datenbestand.

## Renderer-Alternative P (Entscheidung E-7 offen)

Gramps Connect führt den unveränderten CFT-Code per Pyodide im Browser aus und
ersetzt `cairo`/`Pango` durch SVG-aufzeichnende Stand-ins. Für dieses Modul hieße das:
der PHP-`TreeReader` liefert `cft-people-map/1` (Datenschutz bleibt serverseitig),
im Web Worker laufen `compute()` und `paint()` des gepinnten Originals, JavaScript
ergänzt Viewport, Popover, Orts-Icon, Tastatur und Export über die Hit-Regionen.
Dann entfallen weitgehend `Preprocessor` (PHP) sowie `layout.js`, `couple.js`,
`edges.js` und `render.js`; `Scene` reduziert sich auf PeopleMap plus Popup-/Ortsdaten.

Prüfpunkte im Machbarkeitstest CFT-37: Größe und Startzeit, `.wasm` über
`assetUrl()` (fehlender MIME-Typ, `file_get_contents`), CSP, Übersetzung des
Renderer-`_`, Interaktionsschicht, PDF-Export und die AGPL-Lizenz der Stand-ins.
Bis zur Entscheidung gilt Variante J (JavaScript-Port) als Planungsgrundlage.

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

Die [36 Issues](roadmap.md) übernehmen die Phasen 0–3 und zwei Querschnittspakete
aus dem ursprünglichen Konzept sowie CFT-37 zur offenen Renderer-Entscheidung.
CFT-27/F-07 ist bewusst entfallen.
