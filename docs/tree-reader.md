# Datums- und TreeReader-Vertrag (CFT-05 bis CFT-08)

Stand: 17. Dezember 2026. Implementierung gegen webtrees 2.2.6 und den gepinnten
2.3.0-dev-Core; Adapterregeln nach `cft_gramps_adapter.py` am Upstream-Commit
`874dbbf513e51b382c01f23f9340b36065e62b79`.

Die optionalen CFT-1.0.0-Familienfelder, explizite CHIL-/FAMS-Reihenfolge und
Datenschutzgrenzen sind im [Übernahmebericht](upstream-100.md) dokumentiert.
Die natürliche XREF-Sortierung der PeopleMap bestimmt keine Kinderreihenfolge.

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

`read()` akzeptiert 1 bis `GenerationLimits::MAX` sichtbare Ahnengenerationen
(derzeit 6). Die Obergrenze ist ausschließlich in `src/Data/GenerationLimits.php`
festgelegt; Reader, HTTP-Validierung, Generationenauswahl und Einstellungsgrenzen
verwenden denselben Wert. Auch zweistellige Grenzen werden von der Validierung
unterstützt. Der gepinnte Original-Renderer begrenzt die sichtbaren Ebenen jedoch
separat auf 7 einschließlich Wurzelfamilie (`cft_cairo_renderer.py::layout_for`).
Mehr als 6 Ahnengenerationen erfordern deshalb auch eine abgestimmte
Upstream-Änderung; die Modulkonstante allein zu erhöhen genügt nicht.
Intern werden G+2 Ebenen
einschließlich der Wurzel und der Hilfsgeneration gelesen. Die Traversierung ist
besucht-/tiefenbegrenzt; Ahnenschwund und zyklische Eingaben führen nicht zu einer
unbegrenzten Verfolgung. Bei mehr als 10.000 benötigten Personen bricht die
Auswertung ab und liefert keinen scheinbar vollständigen Teilbestand.

Sichtbare Personen der PeopleMap sind natürlich nach XREF sortiert und bei
gleichen Daten stabil. Enthalten sind benötigte Paare, Ahnen und deren sichtbare
biologische Kinder; zulässige private Kinderglyphen besitzen zusätzlich pro
Antwort neue Zufallskennungen (siehe #43).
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
Fakten bleiben außen vor. Der Reader erweitert Faktenrechte nicht über eine eigene Hidden-Zugriffsstufe.
Die eng begrenzte Existenzanzeige privater Kinder folgt der Core-Baum-Option
und wird vor der Ausgabe vollständig anonymisiert (siehe #43 unten).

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

**Getrennte Familienrechte:** Details und Ereignisse einer geschützten Familie
bleiben geschützt. Sind lediglich einzelne Kinder privat, dürfen öffentliche
Partnerverknüpfungen über die isolierte Strukturansicht geprüft werden. Bei
`SHOW_PRIVATE_RELATIONSHIPS=1` erscheinen ausschließlich Core-autorisierte
anonyme Kinderglyphen ohne Identität, Daten oder Aktionen; bei 0 entfallen sie.
Geschützte Verknüpfungsfakten und private Vorfahren werden nicht umgangen.
Die Cache-Trennung und der vollständige Vertrag sind im Abschnitt #43 erläutert.

`PeopleMapRequest` ist die unabhängig geprüfte PSR-15-Anfragegrenze: Parameter,
Baum-/Modulzugriff und Wurzel werden bei jedem Aufruf geprüft. Geschützte,
fehlende und unzulässige Eingaben liefern dieselbe allgemeine Antwort ohne
Kennungen. JSON erhält `private, no-store` und `nosniff`. Es gibt keine
nutzungsübergreifende Genealogie-Zwischenspeicherung.

Der zugriffsgeprüfte Datenendpunkt ist seit #10 registriert; er wird von der
Diagrammseite verwendet. PSR-Tests prüfen die Handler unabhängig, frühere
laufende Core-/Browserprüfungen sind separat in [testing.md](testing.md)
dokumentiert. Ein Handler-Test allein ist kein Server-/Browsertest.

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
bytegleich. Die Reader-Zuordnung für X ist mit #44 ergänzt; Rufname und erweiterte
Wurzelauswahl bleiben getrennte Aufgaben #46/#47.

## Geschlechtswerte (#44)

Der Reader liest nur sichtbare SEX-Fakten. `M` und `F` bleiben unverändert,
GEDCOM `X` wird zum CFT-Code `O` (other). Fehlende, geschützte und nicht unterstützte
Werte werden `U` (unbekannt); geschützte Daten werden nicht über eine alternative
Core-Abfrage erschlossen. Ein X-Fakt ist kein Anlass, Beziehungen umzudeuten.

Die Rollen eines Paares stammen ausschließlich aus den erlaubten HUSB-/WIFE-
Verknüpfungen. X-Personen können beide Positionen einnehmen; auch ein Paar mit
zwei X-Personen wird in der aufgezeichneten Rollenfolge dargestellt. Die Codes
gelten für Partner und Kinderglyphen gleichermaßen. Die Legendenbegriffe werden
unverändert vom Core übernommen: In 2.3 liefert `Enums\Sex::from(...)->label()`
die Bezeichnungen; in 2.2 liefert `SexXValue::values()` die passende Core-Wortwahl
und deren Kontexte. Deutsch: X heißt in 2.3 „Divers“, in 2.2 „Andere“; U heißt
„Unbekannt“ bzw. „unbekannt“. Die `_`-Hook-Schlüssel bleiben die festen CFT-Wörter
`Male`, `Female`, `Other`, `Unknown`. Keine dieser vier Bezeichnungen gehört zum
eigenen Modulkatalog. Der Core entscheidet über die bestätigte Übersetzung.

Die Papierpalette des Originals verwendet `#fcf3d6` für O und Weiß für U.
Der vorhandene Gramps-Farbmodus des Renderers kennt `colors.other-alive`; im
kontrollierten Vertragstest wird diese vierte Farbe ebenfalls geprüft. Die
Admin-/Nutzeroberfläche für Modulfarben bleibt #24 (Vorgabe: vier statt drei
Farben); #44 zieht die übrigen noch nicht vorhandenen Einstellungen nicht vor.

## Rufnamen (#46)

`name_parts` enthält jetzt vier Komponenten: Vornamen, Nachname, strukturierte
Namensbestandteile und Rufname (leer, wenn nicht erfasst). Aus dem ersten sichtbaren
NAME-Fakt wird vorrangig `_RUFNAME` gelesen; andernfalls die mit `*` markierten
Vornamen, einschließlich mehrerer markierter Teile. GIVN-Markierungen werden
berücksichtigt. Alle ausgegebenen Namen sind ohne Stern: PeopleMap, Details,
Familienauswahl und Titel. Der vollständige Name bleibt erhalten; der Original-
Renderer verwendet den vierten Bestandteil für die kurze Beschriftung und den
Titel/Exportnamen. Geschützte NAME-Fakten liefern keine Rufnamen.

## Private Kinderglyphen und Familienauswahl (#43, #47)

`SHOW_PRIVATE_RELATIONSHIPS=0` entfernt nicht sichtbare Kinder vollständig;
bei `1` werden nur vom Core freigegebene Kindbeziehungen anonym maskiert.
Zusätzliche CHIL-Restriktionen bleiben wirksam. Platzhalter besitzen zufällige,
pro Antwort neue IDs, leere Namen, unbekanntes Geschlecht/Lebensstatus und keine
Daten, Ereignisse oder Aktionen. Die Elternpaarfelder dienen allein dem Anschluss
an das Renderer-Layout und behaupten keine biologische Zuordnung des verborgenen
Kindes. Sie stehen nach datierten Kindern. Vorfahren werden nicht anonym durchlaufen.

Der Core schützt Familien auch bei einem einzelnen privaten Kind. Für öffentliche
Partnerverknüpfungen wird deshalb eine ausschließlich strukturelle temporäre
Familienansicht ohne private CHIL-Blöcke durch die Core-Rechteprüfung gelesen.
Ihr Sichtbarkeitscache wird isoliert und anschließend wiederhergestellt; die
Originalfamilie und deren Fakten bleiben geschützt. Diese Ansicht darf niemals
für Ereignisse, Namen oder die Serialisierung verwendet werden.

Familienauswahl und Wurzelvalidierung folgen den vollständigen sichtbaren Familien
beider Partner, auch über weitere Partnerwechsel. Datumssortierung und Gleichstand
per Familienkennung sind deterministisch. Nur reziproke freigegebene Links werden
verfolgt; unverbundene/geschützte Familien bleiben unerreichbar. Suche begrenzt auf
10.000 Familien; eine Überschreitung führt zur generischen Ablehnung.

### Bezug zum Privacy Assistant

Die lokale Prüfung von `hh_privacy_assistant/src/PrivacyAssistantModule.php`
zeigt den Schutz sensibler Fakten über GEDCOM `RESN` sowie administrative
Prüfaufgaben. Eine öffentliche alternative Beziehungssichtbarkeits-API oder
Umsetzung von `SHOW_PRIVATE_RELATIONSHIPS` ist dort nicht vorhanden. #43 bleibt
deshalb bei der Core-Baum-Option und `Fact::canShow()`; es wird weder eine
Pflichtabhängigkeit noch eine konkurrierende Freigaberegel eingeführt. Der
gezielte Abgleich aus #27 ist in [privacy-integration.md](privacy-integration.md)
dokumentiert; eine eigene Datenschutz-Schnittstelle wird nicht benötigt.

## Sterbealter ohne Geburtsdatum (#52)

Der optionale PeopleMap-Wert `death_age` übernimmt ein vorhandenes `DEAT:AGE`
ausschließlich aus sichtbaren DEAT-Fakten. Widersprüchliche Altersangaben aus
mehreren sichtbaren Todesereignissen werden nicht zusammengeführt. Private
Platzhalter besitzen dieses Feld nicht. Unverhältnismäßig lange Werte entfallen.

Der Moduladapter berücksichtigt das Sterbealter für die Kinderglyphe, wenn
kein Geburts-/Taufdatum verfügbar ist. Die unveränderten Originaldateien bleiben
gepinnt. Nach `compute()` wird nur ein gewöhnlicher Kinderstatus angepasst,
wenn die Altersangabe eindeutig in die gewählte Altersklasse fällt; Verbindungen
als Vorfahr, mit Nachkommen oder mit Partner behalten Vorrang. Die Grenzen werden
an `compute()` und die ergänzende Auswertung gemeinsam übergeben (derzeit 5/18).

Beispiel: `DEAT`, `AGE 1d`, `DATE BET 1831 AND 1832`, kein `BIRT`:
Das Kind bleibt enthalten und erhält `i` statt `n`. `birth` und `recorded_birth`
bleiben `null`; Sterbezeitraum, Geburtsreihenfolge und gespeicherte GEDCOM-Daten
werden nicht verändert. Es wird kein vermeintlich genaues Geburtsdatum erzeugt.

Auch verstorbene Kinder ohne Geburts- **und** Altersangabe bleiben enthalten:
Ein datierter Tod oder allein `DEAT Y` genügt. Die unbekannte Lebensdauer wird
weiterhin durch den Originalcode `n` dargestellt, nicht durch Weglassen des Kindes.

Numerische GEDCOM-Alter (Jahre/Monate/Tage und die vom Core unterstützten Wochen),
eindeutige Grenzen sowie INFANT/STILLBORN werden ausgewertet. Fehlende, ungültige
oder über Klassengrenzen unbestimmte Angaben bleiben ohne zusätzliche Einstufung.
Vorhandene Geburts-/Taufdaten werden nicht durch ein widersprechendes AGE ersetzt.

## Abgleich mit hh_privacy_assistant (#27)

Der Assistant setzt oder entfernt nach Administrator-Bestätigung ein gewöhnliches
`RESN CONFIDENTIAL` an Fakten. CFT übernimmt die dadurch wirksamen Core-Rechte;
es liest keine Freigabefristen des Assistants und verändert keine GEDCOM-Daten.
Ein frisch angeforderter Datensatz wird erneut gefiltert, auch für Taufersatz,
Lebenszeichen, Todesbeleg und Sterbealter. CFT läuft ohne installierten Assistant.
[Prüfung und optionale Meldung an hh_legal_notice](privacy-integration.md).
