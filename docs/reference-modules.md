# Was CFT aus huhwt-wtlin und GVExport lernen kann

Code-Review vom 6. Dezember 2026. Die Angaben beziehen sich auf die unten
festgehaltenen Commits, nicht auf eine Funktionsprüfung in einer Live-Installation.

| Projekt | Gelesener Stand | Besonders relevante Dateien |
|---|---|---|
| [huhwt-wtlin](https://github.com/huhwt/huhwt-wtlin) | `832504fb23547789367385c76a8480f968f5a015` | `LINaction.php`, `_LINchart_/src/js/interaction.js`, `dbman.js`, `export.js`, README |
| [GVExport](https://github.com/Neriderc/GVExport) | `c924040d89ff03bac9e7d8c8f28149f48d01708e` | `module.php`, `app/ApiHandler.php`, `Settings.php`, `Diagram.php`, `OutputFile.php`, JavaScript-Ressourcen |

## huhwt-wtlin

`LINaction::getLINAction()` bereitet die Webtrees-Seite und die Datenübergabe
an eine eigenständige JavaScript-Anwendung vor. `getGedcomAction()` liefert
sessionbasierte GEDCOM-Daten und Zusatzinformationen. Das Projekt ist auf einen
größeren, über den erweiterten Sammelbehälter gewählten Datenbestand ausgerichtet.
Im Client sind Daten, Interaktion, verschiedene Ansichten, Browserdatenbank und
Export in getrennte Dateien gegliedert.

Interessant für CFT:

- **HTML und Daten getrennt laden.** Erst die Seite, dann ein eigener Datenrequest.
  CFT verwendet dafür ein kleines, versioniertes Scene-JSON mit bereits serverseitig
  geprüften Daten der gewählten Wurzelfamilie. Ein weiterer GEDCOM-Parser im Browser
  und eine Abhängigkeit vom Sammelbehälter werden nicht benötigt.
- **Viewport vom Diagramm trennen.** `interaction.js::initZoom()` transformiert eine
  gemeinsame SVG-Gruppe mit `d3.zoom()`, setzt Zoomgrenzen und schaltet den automatischen
  Doppelklick-Zoom ab. Für CFT darf Doppelklick stattdessen die Wurzelfamilie wechseln.
  Ob D3 dafür nötig ist, bleibt eine Größen-/Wartungsentscheidung; die Trennung ist nützlich.
- **Mehrere Ansichten brauchen ein gemeinsames Datenmodell.** Die Baum-, Gruppen-
  und Zeitleistenansichten sind ein gutes Strukturbeispiel für die spätere optionale
  CFT-Zeitachse. Sie ersetzen nicht den fachlich festgelegten CFT-Renderer.
- **Downloads sauber kapseln.** `export.js::createDownloadFromBlob()` bündelt
  Blob-Downloads und gibt Object-URLs wieder frei. CFT kann denselben allgemeinen
  Browser-Ansatz für SVG/PNG nutzen, mit vollständiger Scene und eingebetteten Styles.

`dbman.js` speichert Datensätze in IndexedDB. Diesen Teil übernehmen wir für CFT
nicht als Standard: Ein Server kann bereits ausgelieferte Browserkopien nach einer
Rechteänderung nicht nachträglich zurücknehmen. CFT hält Genealogiedaten zunächst
nur im Arbeitsspeicher. Der sessionbasierte Einstieg und die spezielle URL-/Pfad-
Konstruktion sind ebenfalls kein Muster, das der Port unverändert benötigt.

## GVExport

`module.php` implementiert `ModuleChartInterface`, `chartBoxMenu()` und `chartUrl()`.
Der Diagramm-Einstieg prüft `Auth::checkComponentAccess()` und Personen-Zugriff.
`Settings` trennt Standardwerte, Admin-Vorgaben und weitere Präferenzen.
`ApiHandler` bedient Frontend-Aktionen und liefert JSON. `Diagram` beschreibt
Ausgabeformate; `OutputFile` liefert Downloads mit passendem Content-Type und
Content-Disposition. Zum Paket gehören Viz-JavaScript, Panzoom und jsPDF;
optional ist serverseitiges Graphviz nutzbar.

Interessant für CFT:

- **Core-Schnittstellen zuerst.** Menü, Personenbox-Menü, URL-Erzeugung, Modul-
  und Datensatzzugriff direkt über webtrees anbinden. Gemeinsame Prüfungen auch
  auf Daten-, Detail- und Export-Endpunkte anwenden.
- **Einstellungen in Schichten aufbauen.** Feste Standards, Admin-Vorgaben und
  zulässige Nutzereinstellungen getrennt verwalten. Keine riesige Formular-/Renderer-
  Klasse; fachliche Aufbereitung, HTTP, Layout und Darstellung bleiben eigene Bereiche.
- **Exporte als eigene Adapter.** Die gleiche zugriffsgeprüfte Scene in SVG,
  später PNG und Vektor-PDF ausgeben. Formate, Dateinamen und MIME-Typen zentral
  definieren und Darstellung/Export gegeneinander testen.
- **Lokale Ressourcen statt Laufzeit-CDN.** Eine benötigte Bibliothek wird erst
  nach Prüfung von Lizenz, Größe und Zweck mitgeliefert. Die bloße Existenz von
  Viz, Panzoom oder jsPDF in GVExport begründet noch keine CFT-Abhängigkeit.

GVExport baut auf DOT/Graphviz auf und bietet auch serverseitige Prozessaufrufe.
Für die CFT-Lebensspannen und normierten Paarboxen ist ein eigener, deterministischer
SVG-Renderer nach Borges' Geometrie geeigneter. Der erste CFT-Export benötigt
deshalb weder Graphviz noch Shell-Zugriff auf dem Shared Hosting.

## Übernommene Richtung und zugehörige Arbeitspakete

| Empfehlung | Arbeitspakete |
|---|---|
| Eigener Reader und minimales Scene-JSON; Zugriff in jedem Endpunkt | CFT-07, CFT-08, CFT-10 |
| Standard-Chart-Einstieg und kontrollierte Wurzelauswahl | CFT-06, CFT-11 |
| Renderer, Layout und Viewport getrennt; CFT-Geometrie erhalten | CFT-12 bis CFT-15 |
| Ein Exportmodell ohne Graphviz-Pflicht; lokale Bibliotheken gezielt prüfen | CFT-17, CFT-25 |
| Admin-/Nutzereinstellungen; keine automatische dauerhafte Browserkopie | CFT-24 |
| Tastatur, Touch, Themes, Datenschutz und Leistung gemeinsam testen | CFT-02, CFT-08, CFT-29, CFT-34 |

Diese Analyse ist eine gezielte Untersuchung der Architektur und Integration,
keine vollständige Sicherheits- oder Kompatibilitätsprüfung der beiden Fremdmodule.
Es wurde daraus noch kein Quellcode in CFT kopiert.
