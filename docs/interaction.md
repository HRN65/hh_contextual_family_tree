# Interaktion und Ansichtssteuerung (#38, #15)

Stand: 13. Dezember 2026. Die Implementierung setzt auf dem unveränderten
Original-SVG und dessen validierten Hit-Regionen auf. GPL-Bindings sind regulär
paketiert und aktiviert; Runtime-/CSP-Abnahme und Maintainer-Servertest waren
erfolgreich. Anonyme private Kinder erhalten keine Hit-Regionen (#43).

## Bedienung

| Aktion | Maus / Touch | Tastatur |
|---|---|---|
| Person oder Kind ansehen | Klicken / Tippen | Tab zur Person, Enter oder Leertaste |
| Person bearbeiten | „Personenseite“, dort die normalen webtrees-Bearbeitungsfunktionen gemäß Recht | Link per Tab/Enter öffnen |
| Neue Wurzel | Doppelklick oder „Als Wurzel“ im Detailfenster | Shift+Enter |
| Mehrere eigene Familien | Partner im Detailfenster auswählen, dann „Als Wurzel“ | Auswahl mit Standardtasten bedienen |
| Detailfenster schließen | „Schließen“ oder außerhalb tippen | Escape, mit Fokus zurück zur Person |
| Zoomen | Mausrad am Zeiger, −/+, Zwei-Finger-Pinch | +/− im Diagramm |
| Verschieben | An beliebiger Stelle ziehen, auch über Personen; ein Finger | Pfeiltasten im Diagramm |
| Einpassen | „Einpassen“ | 0 im Diagramm |
| Vollbild | „Vollbild“ | F im Diagramm |

Solange das Detailfenster offen ist, bleibt die Person mit einem dunklen Rahmen
und weichem Schatten hervorgehoben (#72). Das gilt für alle ihre Vorkommen im
Diagramm: CFT zeichnet ein mehrfach vorkommendes Ahnenpaar nur einmal, eine Person
mit Nachkommen aus mehreren Verbindungen dagegen in jedem dieser Paare. Auch ihr
Kindersymbol bei den Eltern wird markiert. Der blaue Rahmen zeigt Mauszeiger und
Tastaturfokus an. Beide Rahmen gehören zur Interaktionsebene und erscheinen nicht
in Export oder Druck.

Eine Bewegung ab 4 Pixeln bei gedrückter Maustaste gilt als Ziehen (#73), darunter
bleibt es ein Klick. Die Maus wird erst ab dieser Schwelle an das Diagramm gebunden,
damit Klicks ihre Person behalten. Per Tastatur angesteuerte Personen werden in die
Ansicht geholt; ein Mausklick verschiebt das Diagramm nicht.

Ein Doppelklick auf eine Person mit mehreren eigenen Familien öffnet zuerst die
Partnerauswahl. Er hinterlässt kein altes Detailfenster. Eine Person ohne eigene
Familie kann ihre zugängliche vollständige biologische Herkunftsfamilie als
Wurzel verwenden. Ohne zulässiges Paar erscheint der vorhandene Hinweis.

## Datenschutz und sichere Darstellung

`ChartDetails` liefert die zulässigen Personendaten getrennt von der PeopleMap.
`interactive` ist nur bei freigegebenem Namen und mindestens einem sichtbaren
NAME-Fakt wahr. Fehlende Details, geschützte Namen und Platzhalter erzeugen
keine Klickflächen. Der einzige Personenaktionslink führt zur normalen Personenseite
(ohne Namensslug). Dort steuert webtrees die Bearbeitungsfunktionen mit `canEdit()`.
Ein zusätzlicher „Bearbeiten“-Button mit demselben Ziel entfällt (#41); auch ein
Rohdaten-Link aus einer älteren Antwort wird nicht als Aktion dargestellt.
Das API-Feld `edit_url` bleibt für `cft-chart-data/1` erhalten: nur bei `canEdit()`
gesetzt, identisch mit `url`, sonst `null`. Benutzerdefinierte URLs werden nicht erfunden.

Bootstrap-Popover aus webtrees zeigen Klartextknoten für Namen, Ereignisse und
Orte; Daten werden niemals als HTML eingesetzt. Links müssen HTTP(S) und vom
gleichen Ursprung sein. Ortslinks tragen `data-cft-place` als Anknüpfung für #21;
ein eigenes Orts-Popup gehört weiterhin nicht zu diesen beiden Issues.

Das Original-SVG erhält weder Listener noch Klickrechtecke. Ein separates
Geschwister-SVG bildet die Interaktionsebene. Beide Ebenen liegen in derselben
transformierten Szene, sodass Klickflächen bei Zoom, Pan und Größenänderungen
deckungsgleich bleiben. Die Original-Geometrie wird nicht nachgebaut. Kleine
Kinderglyphen haben vergrößerte Klickflächen; jede Person ist per Tab erreichbar.
Popover und Overlays gehören nicht zum exportierbaren Original-SVG (#17).

## Navigation und Lebensdauer

Wurzel-, Partner- und Formularwechsel laden zunächst die kanonische HTML-Seite
mit `no-store`. Damit bleiben Auswahl, Beschriftungen, TomSelect und die
Zugriffsprüfung auf dem Server. Danach wird der getrennte Datenendpunkt erneut
abgerufen. Der Browser speichert per `pushState` nur die URL, keine Genealogie.
Zurück/Vorwärts lädt die entsprechende Seite und Daten erneut, ohne einen
veralteten Datensnapshot wiederzuverwenden. Eine neue Wurzel wird eingepasst und
fokussiert. Direkte Links und der normale Formular-POST funktionieren weiterhin.

Vor jeder Navigation werden alte Popover, Overlays, Listener und ResizeObserver
entfernt. Der Worker bleibt gemäß #40 erhalten; nur Abbruch, Timeout,
Laufzeitfehler, `pagehide` oder eine geänderte Runtime-Basis ersetzen ihn.
Gleichzeitige Navigationen und verspätete Ergebnisse
werden anhand einer laufenden Kennung verworfen; Laden ist abbrechbar und
begrenzt. Nach Fehlern oder Abbruch liest „Erneut versuchen“ die aktuelle URL
neu, damit Personenauswahl und Diagramm konsistent bleiben. Rückkehr aus dem
Browser-Seitencache startet ebenfalls eine neue Auswertung. Genealogie wird
nicht dauerhaft im Browser gespeichert.

## Nachweise

- `tests/core/ChartDataTest.php`: Namens-/Faktenrechte, explizite Interaktivität,
  Herkunftsfamilie als Wurzel und Bearbeitungsziel für Besucher, Mitglied,
  Bearbeiter, Baumverwalter und Administrator auf beiden Cores.
- `tests/browser/person-actions.cjs`: genau ein Personenaktionslink; auch ein
  älterer oder ungültiger `edit_url` erzeugt keine Rohdaten- oder Doppelaktion.
  Dieser Browser-Test benötigt keinen laufenden Core oder Python-Renderer.
- `tests/browser/person-highlight.cjs`: Hervorhebung bei offenem Popup, mehrfach
  dargestellte Person samt Kindersymbol, alle Wege des Schließens, Personenwechsel
  und unverändertes Original-SVG. Benötigt keinen laufenden Core oder Python-Renderer.
- `tests/browser/interactions.cjs`: tatsächliches Rendering, Bootstrap-Popover,
  Maus/Tastatur, Partnerwahl, Doppelklick, Verlauf ohne Dokumentwechsel,
  Formular/TomSelect, Zoom/Pan, Vollbild, Größenänderung und emulierte Touch-Pinch.
- `tests/browser/interaction-fixtures.cjs`: beide Original-Eingaben, fehlende und
  maskierte Details, sichere Text-/URL-Ausgabe und unverändertes Export-SVG.
- `tests/browser/navigation-errors.cjs`: kein Wurzelpaar, Zurück, abgewiesene
  Navigation, Abbruch, verspätete Antwort und konsistente Wiederholung.

Alle Browserprüfungen laufen lokal in Edge auf beiden gepinnten webtrees-Cores.
Touch ist Browser-Emulation, kein Test auf einem physischen Mobilgerät. Die
CI führt Core-/PHPStan-, Übersetzungs-, Bundle- und Runtime-Tests aus; sie führt
diese Browserprüfungen mit den Test-Ersatzmodulen noch nicht automatisch aus.

Aktualisierung vom 13. Dezember 2026: Die Paketierung und Runtime-Abnahme aus
#49/#50 sind lokal abgeschlossen; das reguläre ZIP enthält den aktivierten
Renderer mit Modul-Worker. Frühere Hinweise auf fehlende Bindings bzw. eine
noch ausstehende Aktivierung beschreiben den damaligen Stand. Hardware-Messung
auf einem echten schwachen Gerät bleibt #51. [Aktueller Einbindungsstand](runtime-integration.md).

## Erweiterte Familienauswahl (#47)

Das Formular zeigt die vollständigen sichtbaren Familien beider Partner mit
beiden Namen und sichtbarem Heiratsjahr, zeitlich sortiert und ohne Doppelte.
Nach der Wahl einer weiteren Verbindung werden die Familien des neuen Paares
angeboten. Die ursprüngliche Personenkennung in der URL darf dabei erhalten
bleiben; die gewünschte Familie muss über freigegebene reziproke Verbindungen
erreichbar sein. Zurück/Vorwärts prüft diesen Pfad erneut. Das Fokuskind wird
nur in seiner tatsächlichen biologischen Herkunftsfamilie hervorgehoben.

## Familienereignisse im Personen-Popup (#54)

Jede Ereigniszeile nennt zuerst Ereignisart und Datum, danach den zugehörigen
Partner als Link zur Familie und anschließend den Ort. Ohne Datum folgt der
Partner direkt auf die Ereignisbezeichnung; ohne Partnername steht die sichtbare
Familienkennung. Familien ohne sichtbare Ereignisse behalten ihren Familienlink,
ohne ein Heiratsereignis zu erfinden. Der Familienkontext bleibt so auch in der gemeinsamen chronologischen Folge
(#53) an jeder Zeile erhalten.
Keine neuen Übersetzungstexte; vorhandene Core-Bezeichnungen bleiben erhalten.

## Chronologische Ereignisfolge (#53)

Personen- und Familienereignisse werden zu einer gemeinsamen Folge zusammengeführt.
Der Server liefert nur für bereits freigegebene Fakten `sort_value`: den frühesten
julianischen Tag der Core-Datumsangabe, bei fehlenden/ungültigen Daten `null`.
So werden partielle Daten, Datumsbereiche und Kalender über webtrees verarbeitet;
lokalisierte Datumstexte werden nicht im Browser interpretiert oder verändert.

Die Folge ist aufsteigend sortiert; Ereignisse ohne verwertbares Datum stehen
am Ende. Gleiche Sortierwerte und undatierte Ereignisse behalten ihre ursprüngliche
Reihenfolge. Der Familien-/Partnerlink bleibt je Ereignis erhalten (#54), auch bei
mehreren Partnerschaften. Familien ohne sichtbare Ereignisse folgen als Links.
