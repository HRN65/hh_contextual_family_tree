# Ladeabbruch bei gut gefülltem Stammbaum (#57)

## Befund am 14. Dezember 2026

Der ergänzte Testbericht korrigiert die erste Beobachtung: In Edge funktionieren
zwei Generationen; ab drei Generationen folgt auf „Familiendaten werden geladen…“
die Timeout-Meldung. Der Nutzer schätzt den Abstand auf etwa 20 Sekunden.
Der aktuelle ausgelieferte JS-Code setzt eine gemeinsame Grenze von 30 Sekunden
für Datenabruf, Python-Start und Zeichnen. Eine genaue Zeitmessung und der Stand
der auf dem Server geladenen Dateien fehlen noch.

Bleibt die Anzeige bis zum Timeout in der Datenphase, ist der Ablauf noch nicht
bis zum Start des Workers gelangt. Auf dieser Grundlage ist ein Pyodide- oder
Zeichenproblem noch nicht belegt. Datenaufbereitung, Antwortübertragung und
JSON-Verarbeitung müssen zuerst getrennt gemessen werden. Eine konkrete langsame
SQL-Abfrage oder Funktion ist bisher nicht nachgewiesen. Ein HTTP-Fehler, etwa ein
serverseitiges Zeitlimit, ist von einem noch laufenden Request zu unterscheiden.

## Rückmeldung mit Diagnosezeile

Der erste Servertest mit der Diagnose-Erweiterung ergab:

```text
CFT 2.2.6.0 | g=3 | phase=data | t=30.0s | limit=30s | request=data | HTTP=pending
```

Damit ist bestätigt, dass nach 30 Sekunden noch keine Antwortheader des
Datenendpunkts beim Browser eingetroffen sind. Worker, Python-Start und Zeichnen
wurden nicht erreicht. Ob PHP noch arbeitet, vor PHP gewartet wird oder Server bzw.
Netzwerk die Antwort zurückhalten, ist damit noch nicht entschieden. Serverzeiten
können erst mit der HTTP-Antwort gelesen werden.

Die Versionsangabe stammt aus `latest-version.txt` auf dem Server. Sie meldet hier
noch 2.2.6.0, obwohl die Diagnose-Erweiterung schon geladen ist. Vor der abschließenden
Bewertung den vollständigen aktuellen Modulstand einschließlich Versionsdatei
hochladen. Anschließend den Datenrequest im Netzwerkfenster und gegebenenfalls
die Serverlogs gezielt auswerten. #57 bleibt bis zum Abschluss der Tests offen.

## Auffälligkeiten im Code (Hypothesen)

- `TreeReader` arbeitet intern mit `generations + 2` als Sammeltiefe
  für die Übergabe. In einem gut gefüllten Baum wächst die Personenmenge daher
  stark; Geschwister und weitere Verbindungen erhöhen sie zusätzlich.
- `FamilyReader.children()` prüft für jedes Kind dessen biologische Familien;
  `biologicalFamilies()` durchläuft deren Kindverweise erneut. Bei großen Familien
  entsteht wiederholte Arbeit. Dieselben Familien werden für beide Partner und
  später nochmals für Personen- und Popup-Daten gelesen.
- Geschützte Familienstrukturen werden für Beziehungsprüfungen in einem isolierten
  Core-Cache ausgewertet. Das ist zum Datenschutz notwendig, kann bei Wiederholung
  aber teuer sein. Keine Optimierung darf Original- und Projektionscache vermischen.
- `ChartDetails` bereitet Ereignisse und Ortsangaben für alle übergebenen Personen
  schon vor dem Zeichnen auf, auch wenn noch kein Popup geöffnet wurde.

Die Messwerte sollen bestimmen, wo eine anschließende Optimierung ansetzt.
Weder Datenschutzprüfungen noch die Verarbeitungsgrenzen werden hier geändert.

## Diagnosezeile im blauen Infobalken

Die technische Zeile wird während des Ladens sekündlich aktualisiert und bleibt
bei Abschluss oder Fehler stehen. Stabile Feldnamen erleichtern das Weitergeben:

| Feld | Bedeutung |
| --- | --- |
| `CFT`, `g` | Version des PHP-Moduls und gewählte Generationenzahl |
| `phase=data` | Daten werden angefordert, übertragen oder als JSON gelesen |
| `phase=runtime` | Browser startet die lokale Python-Laufzeit |
| `phase=drawing` | Python berechnet und zeichnet das Diagramm |
| `t`, `limit` | Vergangene Zeit und aktuelle feste Grenze, jeweils in Sekunden |
| `request=data/page` | JSON-Datenanfrage oder vorgeschaltete Seitennavigation |
| `HTTP=pending` | Noch keine HTTP-Antwortheader empfangen |
| `HTTP=200/…`, `headers` | Antwortstatus und Zeit bis zu den Headern |
| `data`, `KiB` | Zeit bis zum vollständig gelesenen/verarbeiteten JSON und seine UTF-8-Größe |
| `people`, `families` | Anzahl der bereits an diesen Browser freigegebenen Elemente |
| `server-read` | PHP-Zeit für Eingabe-/Zugriffsprüfung und PeopleMap-Aufbereitung |
| `server-details` | PHP-Zeit für Einstellungen und Popup-/Ortsdaten |
| `server-json`, `server-total` | JSON-Aufbereitung und gesamte gemessene Endpunktzeit |
| `worker=cold/warm` | Neue oder bereits vorhandene Browser-Laufzeit |

Serverwerte stehen im `Server-Timing`-Header und werden nur übernommen, wenn der
Header feste numerische Felder enthält. Fehlt vor dem Abbruch jede HTTP-Antwort,
sind noch keine Serverzeiten verfügbar. Browserdaten können allein dann nicht
zeigen, in welcher PHP-Funktion der Server wartet. Auch Warteschlangen vor PHP,
Netzwerk und Serverpuffer können zur Wartezeit beitragen.

Es werden keine Namen, XREFs, GEDCOM-Texte, Antworttexte, internen URLs, SQL-Abfragen
oder Fehlerspuren ausgegeben oder gespeichert. Die Diagnostik verändert keine
Original-Renderer-Dateien und benötigt keine neue Runtime oder Übersetzungen.

## Nächster gezielter Test auf dem betroffenen Server

`src/` und das neu gebaute `resources/js/cft.min.js` gemeinsam hochladen; anschließend
den Browsercache für die Seite neu laden. Einmal mit zwei und einmal mit drei
Generationen testen und die vollständige Diagnosezeile nach dem Abschluss/Abbruch
kopieren. Wenn `HTTP=pending` bis 30 Sekunden stehenbleibt, sind ergänzend der
zugehörige Request im Netzwerkfenster und gegebenenfalls die Serverlogs nötig.
Keine Lasttests und keine weiteren Personenbestände erforderlich.
