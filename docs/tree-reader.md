# Datums- und TreeReader-Vertrag (CFT-05 bis CFT-08)

Stand: 6. Dezember 2026. Implementierung gegen webtrees 2.2.6 und den gepinnten
2.3.0-dev-Core; Adapterregeln nach `cft_gramps_adapter.py` am Upstream-Commit
`c1772e83b9c87a153642bf16578404f9af9fcf07`.

## Aufgezeichnete Daten und Kalender

`CftDate::fromGedcom()` verwendet ausschließlich die webtrees-Datumsdienste.
Die Eingabe bleibt als `original` erhalten; die normalisierten numerischen
Felder dienen der CFT-Aufbereitung. Fehlende oder reine Textdaten werden `null`,
fehlende Monate/Tage bleiben 0. Es werden hier keine Lebensjahre erfunden.

| GEDCOM | CFT-Qualifier |
|---|---|
| ohne Modifikator | exact |
| BEF / TO | before |
| AFT / FROM ohne Ende | after |
| BET … AND / FROM … TO | range mit end_year |
| ABT / EST / CAL / INT | estimated; ursprünglicher Modifikator bleibt erhalten |

Nichtgregorianische Angaben werden über `GregorianDate` des Cores umgerechnet.
Partielle nichtgregorianische Daten erhalten bei konventioneller Umrechnung
keine behauptete Exaktheit. Der Sortierwert ist der erste Julianische Tag des
aufgezeichneten Datums. Originalangabe und normalisierte Geometrie werden getrennt
gehalten; `jsonSerialize()` liefert nur die sechs Felder des Referenzformats.

Die erste datierte BIRT bzw. DEAT hat Vorrang. Fehlt ein nutzbares Datum, folgen
CHR/BAPM bzw. BURI/CREM. Wie im Originaladapter wird ein solches Ersatzdatum für
Geburt/Tod als estimated verwendet; `birth_fallback`/`death_fallback` nennen den
tatsächlichen Ereignistyp, `recorded_birth`/`recorded_death` dessen unveränderte
Datumsangabe. Das ist keine neue Behauptung über das wirkliche Geburts-/Sterbedatum.
Auch ein sichtbares undatiertes Todes-/Bestattungsereignis setzt `alive` auf N.
Y bedeutet hier ausschließlich „kein sichtbarer Todesbeleg“; Altersheuristiken
und geometrische Schätzungen bleiben beim Original im Pyodide-Worker (#37).

Lebenszeichen stammen aus einer begrenzten Liste persönlicher Ereignisse und
sichtbaren MARR/ENGA der eigenen Familien. Postume Ereignistypen (z. B. BURI,
CREM, PROB), beliebige benutzerdefinierte Ereignisse und BEF/TO werden dafür
nicht genutzt. Chronologische Plausibilität/Schätzungen bleiben der Aufbereitung
vorbehalten.

## Wurzel und Leseumfang

`TreeReader::rootFamilies()` prüft Baum- und Modulrechte und liefert ausschließlich
zugängliche vollständige Paare:

1. Eine ausdrücklich gewählte Familie muss eine sichtbare eigene Familie oder
   biologische Elternfamilie der Person sein. Fremde/geschützte Kennungen werden
   gleich behandelt. Die Auswahl der übrigen eigenen Paare bleibt verfügbar.
2. Ohne Vorgabe werden eigene vollständige Paare in FAMS-Reihenfolge angeboten.
3. Sonst wird das erste vollständige biologische Elternpaar in FAMC-Reihenfolge
   gewählt; die Person wird Fokuskind.
4. Ohne zulässiges vollständiges Paar gibt es einen verständlichen Hinweis und
   keine Wurzel. Teilpaare können innerhalb der Vorfahrenstruktur vorkommen.

`read()` akzeptiert 1–6 sichtbare Ahnengenerationen. Intern werden G+2 Ebenen
einschließlich der Wurzel und der Hilfsgeneration gelesen. Die Traversierung ist
besucht-/tiefenbegrenzt; Ahnenschwund und zyklische Eingaben führen nicht zu einer
unbegrenzten Verfolgung. Bei mehr als 10.000 benötigten Personen bricht die
Auswertung ab und liefert keinen scheinbar vollständigen Teilbestand.

Die PeopleMap ist natürlich nach XREF sortiert, bleibt bei gleichen Daten stabil
und enthält nur benötigte Paare, Ahnen und deren sichtbare biologische Kinder.
PEDI birth oder fehlendes PEDI gilt als biologisch; adopted, foster, sealing,
Rada und unbekannte explizite Zuordnungen werden nicht biologisch ausgewertet.
Bei mehreren vollständigen biologischen Paaren gilt das erste sichtbare Paar;
es gibt eine allgemeine Warnung. Zwei unterschiedliche Teilpaare werden nie zu
einem vermeintlich vollständigen Paar kombiniert.

M setzt sichtbares MARR voraus; sichtbares DIV/ANUL führt zu D/A, sonst gilt O
als CFT-Konvention. Wiederholte Familien desselben Paares werden nach dem
Originaladapter zusammengeführt: frühestes bekanntes Heiratsdatum, maßgebliches
spätestes bekanntes Trennungsdatum; Gleichstände und undatierte Fälle bleiben
reihenfolgestabil. Weitere Ehen werden nicht automatisch rekursiv verfolgt.

## Datenschutz vor Serialisierung

`VisibilityPolicy` prüft den aktuellen Nutzer über Core-`TreeService` und
`Auth::checkComponentAccess` sowie den Aktivierungszustand des Moduls.
Personen/Familien benötigen `canShow()`. Fakten werden über die normale
zugriffsgefilterte `facts()`-API gelesen und einzeln geprüft; gelöschte ausstehende
Fakten bleiben außen vor. Keine Daten werden über `AccessLevel::Hidden` gelesen.

Die Einstellung `SHOW_PRIVATE_RELATIONSHIPS` kann in den Core-Komfortmethoden
die normalen Filter absichtlich erweitern. Deshalb verwendet dieser Reader
gegenseitig sichtbare FAMS/HUSB/WIFE bzw. FAMC/CHIL-Fakten. Ein geschützter Link
darf weder Eltern, Kinder, Ehen, Kindercodes noch Warnungen begründen.

Die erste sichtbare NAME-Angabe liefert Klartext und Namensbestandteile.
`canShowName()` allein genügt nicht: der Core kann für Namensanzeige intern
geschützte NAME-Fakten verwenden. Fehlt eine zulässige NAME-Angabe, erscheint
„Private“/„Vertraulich“. Personen, deren Datensatz nicht zugänglich ist, werden
vollständig ausgelassen, auch wenn der Core ihre Namen separat freigibt.
Klartexte sind weiterhin nicht vertrauenswürdige Nutzereingaben und müssen in
künftigen HTML/SVG-Views als Text ausgegeben bzw. passend escaped werden.

**Konservative Familienregel:** Wenn `Family::canShow()` die Details schützt
(auch wegen eines geschützten Kindes), wird die ganze Familie ausgelassen.
Es gibt keine anonymen Kinderglyphen, verräterische Zähler, Dummy-XREFs oder
private Hilfsdaten nur für Geometrie. Dadurch kann der Reader weniger Struktur
zeigen als Core-Diagramme mit ausdrücklich erlaubten privaten Beziehungen.

`PeopleMapRequest` ist die unabhängig geprüfte PSR-15-Anfragegrenze: Parameter,
Baum-/Modulzugriff und Wurzel werden bei jedem Aufruf geprüft. Geschützte,
fehlende und unzulässige Eingaben liefern dieselbe allgemeine Antwort ohne
Kennungen. JSON erhält `private, no-store` und `nosniff`. Es gibt keine
nutzungsübergreifende Genealogie-Zwischenspeicherung.

**Noch keine öffentliche API-Route:** Die Tests rufen den echten PSR-Handler mit
ServerRequest-Objekten auf und prüfen Status, Header und serialisiertes JSON.
Route/Middleware, Scene und laufende HTTP-Requests folgen in CFT-10/11;
die PSR-Tests werden nicht als laufender Server-Test ausgegeben.

## Prüfungen

Die Core-PHPUnit-Suite nutzt die GEDCOM-Fixture in einer frischen Datenbank und
zusätzliche synthetische Fakten für Namen, Links, Todesbelege und Zyklen.
Sie prüft Gäste, Mitglieder, Administratoren, private Bäume, Modulrechte,
deaktivierte Module sowie beide Einstellungen privater Beziehungen und getrennte
Namensfreigabe. PHPStan Level 8 verwendet jetzt die tatsächlichen Klassen beider
Core-Versionen. Die aus GEDCOM erzeugte Referenz-PeopleMap wird auf beiden Cores
verglichen und mit dem unveränderten Python-Original verarbeitet.

Der öffentliche Endpunkt aus #10 ergänzt die PeopleMap um separat geprüfte
Detail-/Ortsdaten. Antwortversion, HTTP-Fehler, Grenzen und Beispiele stehen im
[ChartData-Vertrag](chart-data.md). Er führt keine geometrische Aufbereitung aus.

Die Compute-Referenz wurde mit #45 auf 0.9.3 aktualisiert; der Preprocessor blieb
bytegleich. Die neuen Gramps-Reader-Funktionen für X, Rufname und Wurzelauswahl
sind getrennte Aufgaben #44/#46/#47 und noch nicht als umgesetzt zu verstehen.
