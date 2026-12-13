# ChartData-Endpunkt (#10)

Stand: 13. Dezember 2026. `GET /tree/{tree}/cft-data/{xref}` ist die getrennte
JSON-Route zur Diagrammseite. Bei nicht umgeschriebenen URLs beispielsweise
`index.php?route=/tree/example/cft-data/I1&generations=2&family=F1`.
Der Endpunkt führt weder `compute()` noch `paint()` aus und liefert keine Geometrie.

## Eingaben und Antwortvertrag

`xref` kommt ausschließlich aus dem Pfad; ein zusätzliches Query-`xref` wird
abgewiesen. `family` ist optional, muss aber von einer zugänglichen eigenen oder biologischen Elternfamilie aus
über vollständige sichtbare Familien beider Partner erreichbar sein (#47). `generations` ist eine ganze Zahl
zwischen 1 und 6, Standard 2. Leere/mehrwertige Parameter sind ungültig.

Erfolgreiche Antworten tragen die Version `cft-chart-data/1`:

| Feld | Inhalt |
|---|---|
| `schema` | `cft-chart-data/1` |
| `request` | Validierte Person, tatsächlich gewählte Familie oder `null`, sichtbare Ahnengenerationen G |
| `renderer.visible_generations` | G+1 für die Original-Scene |
| `people_map` | Unverändertes Referenzformat `cft-people-map/1`, einschließlich G+2 interner Generationen, Referenzjahr, Wurzel, Auswahl/Fokuskind und Warnungen |
| `persons` | Objekt nach sichtbaren Personen-XREFs; keine Einträge für anonyme private Kinder |
| `families` | Objekt nach Familien-XREF für deren zulässige eigene Familien |

Die PeopleMap ist im [Referenzvertrag](../tests/reference/README.md) beschrieben.
Ein Personen-Detail enthält `xref`, Klartext-`name`, `interactive`, `url`, `edit_url`, `root_url`,
`events` und die Liste `families`. `url` führt zur normalen Personenseite.
`edit_url` bleibt als Kompatibilitätsfeld erhalten: bei `canEdit()` identisch mit
`url`, sonst `null`; es führt nicht mehr zum Rohdaten-Editor (#41). Das Popover
zeigt nur einen Personenaktionslink. Die Bearbeitung erfolgt über die normalen
webtrees-Funktionen auf der Personenseite. `root_url` ist bei einem zugänglichen
vollständigen eigenen Paar oder als Rückfall bei einer vollständigen biologischen
Herkunftsfamilie gesetzt, sonst `null`. Die erneute Navigation prüft den Zugriff selbständig.
`interactive` ist nur bei freigegebenem Namen und sichtbarem NAME-Fakt wahr;
fehlende oder maskierte Detaildatensätze erhalten keine Klickflächen.
Familiendetails enthalten `xref`, `url`, zwei erlaubte `partners` mit
`xref`/`name`/`url` sowie `events`. Weitere Partner können außerhalb der PeopleMap
liegen: Sie werden nur als sichtbarer Kontext dieser zulässigen Familie geliefert,
nicht rekursiv in den Stammbaum aufgenommen.

Persönliche Ereignisse: BIRT, CHR, BAPM, DEAT, BURI, CREM.
Familienereignisse: MARR, DIV, ANUL, ENGA. Jedes sichtbare Ereignis hat `tag`,
Klartext-`label`, vom Core formatiertes Klartext-`date`, die erfasste
`date_original` und `place` oder `null`. Undatierte Ereignisse bleiben erhalten.
Die Ereignisliste erfindet keine Ersatz-Geburt: Taufen bleiben Taufen;
geometrische Ersatzdaten stehen getrennt in der PeopleMap.

`place` enthält `label` nach den Core-Einstellungen für Ortskürzung und
Präfix/Suffix, `full_name`, `url`, sowie erfasste `latitude`/`longitude` oder
`null`. Koordinaten stammen nur aus dem jeweiligen sichtbaren Fakt; kein externer
Geocoder wird aufgerufen. Die eigentliche Ortsanzeige folgt in #21.

Alle Anzeigezeichenketten sind **Klartext**, kein HTML. Der Client muss sie als
Text einsetzen, auch wenn sie Zeichen wie `<` oder `&` enthalten. URLs für
Personen/Familien enthalten keine vom Core erzeugten Namens-Slugs.

Konkrete Antworten mit ausschließlich erfundenen Daten:

- [Person ohne zulässiges Wurzelpaar](examples/chart-data-no-root.json)
- [Person mit mehreren Familien](examples/chart-data-multiple-families.json)

Ohne Wurzel ist die Antwort weiterhin 200, mit leeren Objekten, leerer Wurzel
und einem zulässigen Hinweis in `people_map.selection.message`.

## Zugriff, Fehler und Begrenzung

Jeder Request prüft Baum-, Modul-, Datensatz-, Namens-, Fakten- und
Beziehungsrechte über die vorhandene VisibilityPolicy und den Reader.
Geschützte Ereignisse werden auch nicht als Ort, Datum oder Link übertragen.
Es gibt keinen Daten-Snapshot über Requests oder Nutzer hinweg. Lediglich die
Ortsformatierung wird innerhalb eines einzelnen Detail-Lesevorgangs wiederverwendet;
Koordinaten bleiben an den einzelnen geprüften Fakt gebunden.

| Status | Bedeutung |
|---|---|
| 200 | Vollständige zulässige Antwort oder Hinweis ohne Wurzel |
| 400 | Ungültige Parameter |
| 404 | Fehlende, geschützte oder unpassende Eingabe; einheitlicher Fehler ohne XREF |
| 405 | Handler unterstützt ausschließlich GET; Core-CSRF kann schreibende HTTP-Requests vorher abweisen |
| 413 | Verarbeitungsgrenze überschritten; ausschließlich Fehler, kein Teilstammbaum |

Grenzen: 10.000 benötigte Personen im Reader, 20.000 Detail-Ereignisse,
8.192 Bytes pro Detailtext/Ortsangabe und 8 MiB für die JSON-Antwort.
Jede Handler-Antwort setzt `application/json; charset=utf-8`,
`Cache-Control: private, no-store` und `X-Content-Type-Options: nosniff`.
Die Antwort wird nicht dauerhaft im Browser gespeichert.

## Prüfung und Leistung

Die Core-Suite prüft beide Versionen einschließlich Rollen, Scope, privaten
Fakten/Links/Namen, Ortspräferenzen und Übergröße. Zusätzlich ruft
`tests/browser/chart-data.cjs` die echte Route in zwei isolierten laufenden
Installationen als Gast und Administrator auf. Mitgliedszugriff wird in der
Core-Suite geprüft. Das ist noch keine Renderer-Einbindung aus #37.

`tests/benchmark/chart-data.php` erzeugt 510 erfundene Personen in 255 Paaren
für sechs sichtbare Ahnengenerationen und misst Handler-Laufzeit, Abfragen und
Antwortgröße. Der Aufruf verlangt wie die Core-Tests einen frischen markierten,
unkonfigurierten Test-Core mit Produktionsabhängigkeiten:

```sh
CFT_CORE=/path/to/disposable/core php tests/benchmark/chart-data.php
```

[Lokale Messwerte](../tests/reports/chart-data-2026-12-07.json) nennen Hardware,
Rolle, SQLite, Stichproben und Messumfang. Handler-Messungen schließen Core-Boot
und Fixture-Import aus; HTTP-Messungen enthalten den vollständigen lokalen Request.
PHP-Spitzenspeicher enthält auch den vorherigen Fixture-Import und ist kein
isolierter Handler-Verbrauch. Ein Shared-Hosting-Leistungsnachweis liegt damit
nicht vor; N-02 bleibt ein Ziel und #33 das Paket für weitere Leistungstests.

## Anonyme Kinder (#43)

Bei aktivierter Core-Baum-Option für private Beziehungen kann `people_map`
zusätzlich neutrale `private:true`-Datensätze mit zufälligen Antwort-IDs enthalten.
Diese haben keine personenbezogenen Daten und erscheinen weder in `persons` noch
in den Hit-Regionen. Bei ausgeschalteter Option fehlen sie vollständig.
Originalfamilienereignisse bleiben unter den unveränderten Core-Faktenrechten.

## Aufgezeichnetes Sterbealter (#52)

PeopleMap-Personen können zusätzlich `death_age` mit einem kurzen sichtbaren
GEDCOM-`DEAT:AGE` enthalten. Es dient der Kinderglyphen-Einstufung ohne BIRT und
wird nicht als errechnetes Geburtsdatum oder neuer Genealogie-Fakt ausgegeben.
Es ist optional; vorhandene Verbraucher ohne dieses Feld bleiben kompatibel.

## Sortierwert der Popup-Ereignisse (#53)

Jedes sichtbare Personen-/Familienereignis liefert zusätzlich `sort_value`
(frühester julianischer Tag aus dem Core oder `null`). Der Browser verwendet ihn
für die gemeinsame Chronologie; `date` und `date_original` bleiben unverändert.
Es werden keine geschützten Fakten als Sortierhinweise hinzugezogen.
