# Kontext-Familienbaum — Anleitung

[English](help.md) · [README](../README.md)

## Kompakte Ansicht auf der Personenseite

Öffnen Sie auf der Personenseite den Tab **Kontext-Familienbaum**. Er lädt erst beim
Öffnen und zeigt das Wurzelpaar und zwei Ahnengenerationen. Zoomen und Einpassen
sind möglich. Ein Klick öffnet dasselbe Personen-Popup wie auf der Diagrammseite;
ein Doppelklick oder die Wurzel-Aktion wechselt zur Person mit geöffnetem CFT-Reiter.
Bei mehreren Partnerschaften bietet das Popup die Familienauswahl an.
**Im Diagramm öffnen** übernimmt dieselbe Wurzelfamilie. Die kompakte Ansicht hat
keine Exporte oder Einstellungen. Der Administrator konfiguriert
den Tab über die normale webtrees-Tabverwaltung. Sowohl Tab- als auch Diagrammzugriff
müssen freigegeben sein.

## Einstieg und Familienauswahl

Öffnen Sie **Diagramme → Kontext-Familienbaum**, das Diagramm-Menü einer Person
oder den Button auf einer Familienseite. Wählen Sie eine Person und eine
zugängliche Familie. Die Familienauswahl zeigt beide Partner und, soweit sichtbar,
das Heiratsjahr. Sie folgt der ursprünglichen zeitlichen Sortierung; undatierte
Verbindungen stehen zuletzt. Die Familien beider Partner stehen zur Auswahl.
Nach einem Wechsel werden die weiteren Familien des neuen Paares angeboten.
Die Python-Laufzeit bleibt dabei geladen.

Beispiel: Wählen Sie bei einer Person mit zwei Verbindungen die zweite Familie
und danach eine weitere Verbindung ihres Partners. Diese Familie wird zur Wurzel.
Hat eine Person keine vollständige zugängliche eigene Familie, kann ihre
biologische Herkunftsfamilie verwendet werden. Die Person erscheint als Fokuskind.

**Generationen** zählt die Vorfahrengenerationen oberhalb des Wurzelpaares:
Bei 2 erscheinen das Wurzelpaar und zwei Vorfahrengenerationen. Wählbar sind 1 bis 6.

Wird die ausgewählte Person als Fokuskind unter dem Elternpaar dargestellt,
kennzeichnen das vergrößerte Symbol und die Beschriftung diese Person. Im Popup
steht **Familie mit Partner als Wurzel**, wenn eine eigene zugängliche Familie vorhanden
ist. Bei mehreren eigenen Familien lässt sich zuvor der Partner auswählen.
Andernfalls wird kein Button zum erneuten Öffnen derselben Herkunftsfamilie angeboten.

## Diagramm und Legende lesen

Paare und Kinder sind nach Generationen angeordnet. Lebenszeitbalken und
Verbindungslinien zeigen den Familienkontext; wiederholt auftretende Vorfahren
machen Ahnenimplex sichtbar. Öffnen Sie die **Legende** für die ursprünglichen
CFT-Farben, Markierungen fehlender Daten und Kindersymbole einschließlich früher
Todesfälle. Männlich, weiblich, weiteres und unbekanntes Geschlecht verwenden die
Bezeichnungen der jeweiligen webtrees-Version und Sprache.

Beispiel: Ein früh verstorbenes Kind und ein Kind ohne Datumsangaben tragen
unterschiedliche Symbole. Lesen Sie die Legende, statt aus der Größe eine genaue
Lebensdauer abzuleiten. Für das Layout geschätzte Daten ändern keine GEDCOM-Daten.
Hinterlegte Rufnamen werden an den Original-Renderer übergeben; webtrees-Sternchen
erscheinen nicht als Bestandteil des Namens.

## Details und Navigation

Ein Klick auf eine Person oder ein Kind öffnet die sichtbaren Ereignisse, Daten,
Orte, den Familienkontext und einen Link zur normalen Personenseite. Dort gelten
die gewöhnlichen Bearbeitungsrechte. Doppelklick oder **Als Wurzel** wechselt die
Wurzel; bei mehreren Familien kann zuvor im Popup die Familie gewählt werden.

Solange das Popup offen ist, markiert ein dunkler Rahmen die ausgewählte Person an
allen Stellen im Diagramm, auch ihr Kindersymbol unter den Eltern. Ein mehrfach
vorkommendes Ahnenpaar wird nur einmal gezeichnet; eine Person mit Nachkommen aus
mehreren Verbindungen erscheint dagegen in jedem dieser Paare, zum Beispiel wenn
beide Partner von Halbgeschwistern abstammen.

| Aktion | Maus / Touch | Tastatur bei Fokus auf Diagramm / Person |
|---|---|---|
| Details | Klicken / Tippen | Tab zur Person, Enter oder Leertaste |
| Details schließen | Schließen / außerhalb klicken | Escape |
| Neue Wurzel | Doppelklick / Popup-Aktion | Shift+Enter auf einer Person |
| Zoomen | Mausrad / Pinch / Buttons | + / − |
| Verschieben | An beliebiger Stelle ziehen, auch über Personen | Pfeiltasten |
| Einpassen | Button | 0 |
| Vollbild | Button | F |

Zurück/Vorwärts im Browser stellt die Auswahl mit erneuter Zugriffsprüfung her.

## Datenschutz und Einstellungen

Administratoren aktivieren Modul und Diagrammzugriff in der webtrees-Verwaltung.
Die Datenschutzregeln für Baum, Personen, Familien, Namen und Fakten gelten auch
hier. Die Modulkonfiguration legt Diagrammstandards, vier Modulfarben und die Anzeige
des Familienseiten-Buttons fest. Angemeldete Nutzer können über das Zahnrad eigene
Darstellungsoptionen übernehmen oder die Admin-Vorgaben wiederherstellen. Gäste
verwenden die Admin-Vorgaben. Diagramm, Legende und Export verwenden dieselbe
Palette und einen weißen Hintergrund. [Details zu Einstellungen](settings.md).

Ist **Private Beziehungen anzeigen** in den Baum-Einstellungen eingeschaltet,
kann ein geschütztes Kind als neutrales anonymes Symbol erscheinen, soweit
webtrees diese Beziehung freigibt. Es enthält weder Namen, Geschlecht, Daten noch
eine ursprüngliche Kennung und hat kein Popup und keine Navigation. Es steht nach
den datierten Kindern, ohne seine Geburtsreihenfolge offenzulegen. Bei ausgeschalteter
Option entfällt es. Geschützte Verknüpfungsfakten bleiben geschützt. Bei geschützten
Vorfahren endet der Zweig. Ein Platzhalter behauptet keine biologische Zuordnung,
die der Betrachter nicht sehen darf.

Vergleichen Sie beim Datenschutztest dieselbe Familie als Besucher und Mitglied.
Nach der Anmeldung können entsprechend den webtrees-Rechten weitere Angaben erscheinen.

## Export und Druck

Für PDF **Drucken** und im Browser **Als PDF speichern** wählen. Diagramm und
optionale Legende werden auf eine Seite eingepasst; vorgeschlagen ist A4 quer.
Die eigenen Kopf-/Fußzeilen des Browsers ausschalten. PDF-Ausgaben aus Edge und
Chrome sind auf auswählbaren Text und eingebettete Schriften geprüft. Ein externer
Konvertierungsdienst wird nicht verwendet.


**SVG** liefert eine Vektorgrafik, **PNG** ein Bild mit 1×, 2× oder 4× Auflösung.
Die Legende kann mit ausgegeben werden. Exportiert wird das gesamte Diagramm,
nicht nur der gezoomte Ausschnitt; Buttons und Popups entfallen. Die Druckansicht
nutzt den Browserdruck und dessen PDF-Funktion. Ein eigener Vektor-PDF-Export
und JPEG gehören nicht zum Funktionsumfang des Moduls.

## Installation, Aktualisierung und Fehlerhilfe

Laden Sie das vollständige Modul nach `modules_v4/hh_contextual_family_tree`,
einschließlich `src`, `resources` mit allen Laufzeitdateien und den in der
[README](../README.md#-installation) aufgeführten Dateien im Hauptverzeichnis.
Nur `src` und `resources` genügen nicht. Keine Versionen mischen und keine
Ersatzmodule manuell ergänzen. Aktivieren Sie Modul und Diagrammzugriff und laden
Sie die Seite nach einer Aktualisierung neu.

Das erste Diagramm lädt die mitgelieferte Python-Laufzeit; spätere Familienwechsel
sind schneller. Laden lässt sich abbrechen und wiederholen. Bei einer fehlenden
Seite prüfen Sie den vollständigen Upload, die Person und die Modulrechte.
Bei blockierter Laufzeit prüfen Sie WebAssembly, Worker und Skripte vom eigenen
Server sowie dessen Fehlerprotokoll. Weder CDN noch Gramps-Installation sind
nötig. Messungen auf schwacher Hardware bleiben in
[#51](https://github.com/hartenthaler/hh_contextual_family_tree/issues/51) offen.

Bitte Fehler mit Modul-, webtrees- und Browserversion, erwartetem und tatsächlichem
Verhalten und möglichst einer erfundenen GEDCOM-Datei melden. Keine privaten
Familiendaten veröffentlichen. Die Sortierung der Popup-Angaben und ein fehlendes
Kind ohne Vornamen werden in #52–#54 untersucht; maßgeblich ist der aktuelle Issue-Stand.

## Datumsbereiche und Kindersymbole in der Legende

`BET 1800 AND 1810` wird vollständig eingelesen. Das unveränderte Original-CFT
verdichtet den Bereich für die Zeichnung: Geburt als `>1800`, Tod als `<1810`,
Heirat oder Scheidung/Aufhebung als Mitteljahr `1805`. Der Bereich wird also
nicht als `1800–1810` ausgeschrieben; die Grenzzeichen sind eine vereinfachte
Darstellung, keine vollständige Wiedergabe der GEDCOM-Datumssemantik. Das
vollständige erfasste Datum steht im Personen-Popup. Dasselbe Prinzip gilt
für `FROM … TO …`. Die Erläuterung erscheint auch beim Export mit Legende.

Die früher vorangestellten Buchstaben waren interne Statuscodes, keine
GEDCOM-Kennzeichen. In der Legende stehen nun nur Symbol und Beschreibung:

| Interner Code | Bedeutung |
|---|---|
| n | Angaben reichen für eine genauere Einordnung des weiteren Lebens nicht aus |
| i | Vor dem fünften Geburtstag verstorben |
| m | Mit 5 bis 17 Jahren verstorben |
| s | Lebend oder verstorben, ohne erfasste biologische Nachkommen |
| c | Mit Partner, aber ohne erfasste biologische Nachkommen |
| g | Mit erfassten biologischen Nachkommen |
| a | Direkter Vorfahr; Verbindungspfeil zur nächsten Generation |

Die Aussage über Nachkommen bezieht sich auf die für den Nutzer freigegebenen,
eingelesenen genealogischen Daten. Adoptiv- und Pflegekinder zählen derzeit
nicht als biologische Nachkommen.

## Hinweise zu mehreren Elternzuordnungen

Der Statusbereich sammelt Hinweise für alle eingelesenen Personen, auch auf der
Personenseite. Ein Hinweis auf mehrere Elternzuordnungen nennt deshalb die
betroffene Person, soweit ihr Name freigegeben ist. Er bezieht sich nicht
automatisch auf den Probanden. Weitere Partnerschaften eines Elternteils werden
nicht zu Elternverknüpfungen des Kindes: Bei nur einer FAMC-Zuordnung bleibt
diese die Herkunftsfamilie, unabhängig von der Reihenfolge der Partnerschaften.

## Eine Anmerkung im Diagramm ergänzen

Im Zahnrad-Dialog steht **Anmerkung für diese Ansicht** auch Gästen zur Verfügung.
Text eingeben, Position, Breite und Schriftgröße wählen und **Anmerkung anwenden**
anklicken. Die Anmerkung erscheint auch in SVG-/PNG-Exporten und Druck/PDF.
**Anmerkung löschen** entfernt nur den Text und lässt den Dialog offen; Position,
Schriftgröße und andere noch nicht übernommene Formularwerte bleiben erhalten.
Die vertikale Position zählt von oben nach unten. **Diagrammeinstellungen
übernehmen** wendet auch den Anmerkungsentwurf an, ohne ihn im Nutzerprofil
zu speichern. Beim Wurzelwechsel innerhalb der geöffneten
Seite bleibt sie erhalten; vollständiges Neuladen löscht sie. Sie wird weder im
Nutzerprofil noch im Browserspeicher gespeichert oder an den Server geschickt.
Bitte prüfen, ob der gewählte Platz andere Diagrammelemente überdeckt.

## Zeitachse lesen

Lässt der Administrator Zeitachsen zu, finden Sie in Ihren Diagrammeinstellungen
(Zahnrad) die Option **Zeitachsen anzeigen**. Jede Generation erhält dann am linken und
rechten Rand ein eigenes Achsensegment. Die Jahre nehmen nach unten zu: Die Oberkante eines
Kastens steht beim Geburtsjahr, die Unterkante beim Todesjahr. Vergleichen Sie die
Kästen innerhalb einer Generation, denn die Segmente benachbarter Generationen
überschneiden sich zeitlich. Paare ohne verwertbare Daten stehen in der Mitte ihrer
Generation und haben keine Position auf der Achse.

## Ortsdarstellung wählen

In der Modulverwaltung oder im persönlichen Zahnrad-Dialog lassen sich GEDCOM
PLAC, lokale _LOC-Hierarchien zum Ereigniszeitpunkt/heute sowie optionale GOV-Hierarchien
wählen. Für PLAC stehen die webtrees-Vorgabe, vollständiger Ort, Ort allein und
Ort mit Ländername oder ISO-Ländercode zur Auswahl. _LOC-Hierarchien bleiben
vollständig. Quelle und Zeitbezug werden angezeigt. Bei einem Wechsel innerhalb
eines Datumsbereichs erscheinen datierte Varianten. Fehlende oder offene Daten
werden nicht stillschweigend durch heute ersetzt. GOV benötigt GOV4Webtrees und
eine ausdrückliche GOV-Kennung und lädt erst beim Öffnen des Personen-Popups;
lokale Angaben funktionieren ohne dieses Zusatzmodul. GOV-Hierarchien enthalten auch
Staatenbünde wie Österreich-Ungarn oder den Deutschen Bund. In der Modulverwaltung
lassen sich Staatenbünde über ihre GOV-Kennung ausblenden; anfangs sind das der
Völkerbund, die Vereinten Nationen und die Europäische Union. [Einzelheiten](places.md).
