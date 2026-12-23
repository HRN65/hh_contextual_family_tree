# Synthetischer CFT-Teststammbaum

`cft-test.ged`: UTF-8 mit GEDCOM-5.5.1-Kopf, ausschließlich erfundene Daten.
Seit #44 enthält die Randfall-Fixture zusätzlich GEDCOM-7-artiges `SEX X`;
sie ist deshalb keine vollständig standardkonforme 5.5.1-Beispieldatei.
43 Personen, 19 Familien, ein Einsender. Die Randfälle sind absichtlich teils
widersprüchlich; sie sind keine Empfehlungen für genealogische Erfassung.
Referenzjahr für spätere CFT-Erwartungen: **2026**, Säuglingsgrenze 5,
Volljährigkeit 18, Höchstalter 95 Jahre. Die Tabelle beschreibt die erwartete
spätere Auswertung, nicht einen bereits implementierten TreeReader.

| Fall | XREFs | Erwartung / Besonderheit |
|---|---|---|
| Wurzel / Cousinenehe | `I_ROOT`, `F_ROOT`, `F_PATERNAL`, `F_MATERNAL`, `F_SHARED` | Beide Elternlinien führen zu `F_SHARED` über dessen zwei Kinder `I_UNCLE` und `I_AUNT`; Ahnenschwund |
| Geschlecht X als Partner und Kind | `I_AUNT`, `F_MATERNAL`, `F_SHARED` | `SEX X` wird `O`: dieselbe Person steht als WIFE in der Partnerfamilie und als CHIL bei ihren Eltern |
| Drei Familien einer Person | `I_MULTI`, `F_MULTI1`–`F_MULTI3` | Drei FAMS in Erfassungsreihenfolge; frühere/spätere Ehemarken |
| DIV / ANUL | `F_MULTI1`, `F_DIV_UNDATED`, `F_MULTI2`, `F_ANUL_DATED` | Jeweils mit und ohne Datum; Status D bzw. A |
| Kein MARR | `F_NO_MARR` | CFT-Konvention O gemäß E-1 |
| Adoption / Pflege | `I_ADOPTED` / `F_ADOPT`, `I_FOSTER` / `F_FOSTER` | PEDI adopted/foster; nicht als biologische Abstammung auswerten |
| Zwei biologische Elternpaare | `I_AMBIG`, `F_NO_MARR`, `F_SECOND_PARENTS` | Zwei FAMC ohne PEDI: erste Zuordnung, Warnung gemäß E-2 |
| CHR / BAPM; BURI / CREM | `I_CHR`, `I_BAPM` | Keine BIRT/DEAT; Ersatzdaten ausdrücklich als Ersatz behandeln |
| ABT / EST / CAL | `I_ABT`, `I_EST`, `I_CAL` | Aufgezeichnete Unsicherheit erhalten |
| BEF / AFT / BET / FROM | dieselben sowie `I_BET` | Offene, begrenzte und Zeitspannen-Daten |
| Julianischer Kalender | `I_JULIAN` | `@#DJULIAN@ 1 JAN 1800` |
| Kindercodes i / m / s | `F_CHILD_CODES`: `I_INFANT`, `I_MINOR`, `I_ADULT` | Tod unter 5 / unter 18 / im Erwachsenenalter |
| Kindercode c / g | `I_MARRIED`, `I_DESC`, `F_CHILD_MARRIED`, `F_CHILD_DESC` | Ehe ohne Kinder / Nachkommen; g hängt vom gewählten Abstammungspfad ab |
| Kindercode n / Lebenszeichen s | `I_UNKNOWN`, `I_LIFE` | Keine spätere Nachricht / RESI 1930 und CENS 1940 |
| Direkter Vorfahr a | `I_FATHER` oder `I_MOTHER` beim Fokus `I_ROOT` | Vorrang des direkten Abstammungspfads vor anderen Kindercodes |
| Junge lebende Person | `I_YOUNG` | BIRT 2020, kein DEAT; s / Lebend-Vermutung |
| Personen-Datenschutz | `I_PRIVATE`, `I_CONF` | RESN privacy / confidential |
| Familien-/Ereignis-Datenschutz | `F_PRIVATE`, `I_EVENT` | Familien-RESN sowie RESN an MARR, RESI und OCCU |
| Teilpaare | `F_FATHER_ONLY`, `F_MOTHER_ONLY` | Nur Vater / nur Mutter |

## Historische Importe (6. Dezember 2026, vor Ergänzung von SEX X)

| Anwendung | Eingabe | Ergebnis |
|---|---|---|
| webtrees 2.2.6 | unveränderte `cft-test.ged` | Erfolgreich über echten GedcomImportService in frischer SQLite-Datenbank: 43 Personen, 19 Familien, 115 Links, 72 Datumseinträge, 43 Namen |
| webtrees 2.3.0-dev, Commit `5db0d582aed2cf7c5e72def6efc74f1b6bccef2e` | unveränderte `cft-test.ged` | Gleiches erfolgreiches Ergebnis |
| Gramps AIO64 6.0.6 | Gramps-Importfassung | Importbericht „Keine Fehler entdeckt“, anschließender GEDCOM-Export mit 43 Personen und 19 Familien |

**Gramps-Abweichung:** Der unveränderte Datensatz ergibt in Gramps 6.0.6 drei
Meldungen „Zeile ignoriert, da nicht verstanden“ für Ereignis-RESN. Der Parser
`gramps/plugins/lib/libgedcom.py` unterstützt dort `_PRIV`, aber kein `RESN`.
`prepare-gramps.py` ersetzt deshalb ausschließlich die drei Zeilen
`2 RESN privacy/confidential` durch `2 _PRIV Y`. Personen-/Familien-RESN und alle
anderen Daten bleiben unverändert. Gramps kennt bei Ereignissen nur ein
boolesches Privatkennzeichen; webtrees-Zugriffsstufen sind damit nicht testbar.
Die vollständige Datei bleibt die verbindliche Datenschutz-Fixture für webtrees.
Der Unterschied wird nicht als fehlerfreier Originalimport ausgegeben.

```sh
python3 tests/fixtures/prepare-gramps.py build/cft-test-gramps.ged
# GRAMPSHOME auf ein eigenes, leeres Testverzeichnis setzen!
gramps -q -C "CFT synthetic test" -i build/cft-test-gramps.ged -e build/gramps-roundtrip.ged
```

Import und Strukturprüfungen sind Phase 0. Die daraus erzeugte PeopleMap,
Datumsnormalisierung und Datenschutzrollen werden inzwischen durch die
Core-Suite für CFT-05/CFT-07/CFT-08 geprüft. Kindercodes und die eigentliche
PHP-Aufbereitung folgen mit CFT-09. Ein visueller
Gramps-CFT-PDF-Export ist optional und noch nicht erzeugt.

## Erweiterung Geschlecht X (#44, 12. Dezember 2026)

Die aktualisierte Datei wurde auf beiden webtrees-Cores erneut importiert;
Anzahl von Personen, Familien, Links, Datums- und Namenseinträgen bleibt gleich.
Der Reader exportiert für `I_AUNT` nun `sex: O`. Die ursprüngliche Gramps-
GEDCOM-Importprobe oben wurde mit dieser Erweiterung nicht wiederholt; sie ist
kein Nachweis für Gramps' eigene Interpretation von `SEX X`.

Die PeopleMap wurde aus dem echten webtrees-Reader neu erzeugt und mit dem
Original-Preprocessor von CFT 0.9.3 ausgewertet. Nur die drei zugehörigen
Geschlechtsfelder ändern sich (`sex_m: F → O`, zweimal `genero: MF → MO`).
Datumswerte, Zuordnungen und übrige Referenzdaten bleiben gleich. Die beiden
Referenzen laufen außerdem im echten Pyodide-Vertragstest mit dem Original-
Renderer; zusätzliche Paare prüfen O auf beiden Partnerpositionen und als Kind.

Die Rufnamenfälle aus #46 verwenden `Felix Karl* /Cousin/` und Miras
explizites `NAME:_RUFNAME Mirjam` (Mira Cousin). Der Reader liefert Karl bzw.
Mirjam als vierten Namensbestandteil, ohne Sternzeichen. Personenzahlen und
Verknüpfungen bleiben unverändert.

## Ergänzung #43

Ein isoliertes öffentliches Elternpaar mit privatem Kind testet die Baum-Option
für private Beziehungen, ohne die bestehende Referenz-Wurzel zu verändern.
Die Fixture enthält jetzt 45 Personen und 20 Familien. Die frühere Aussage zu
unveränderten Anzahlen bezieht sich ausschließlich auf die Rufnamenänderung #46.


## Komplexe Familien für #29 (`komplex.ged`)

Autor: **Hermann Hartenthaler**. Quelle laut übergebener Herkunftsangabe:
[Hartenthaler/gedcom-testdatei auf gitlab.genealogy.net](https://gitlab.genealogy.net/Hartenthaler/gedcom-testdatei),
Discourse „Ungewöhnliche Stammbäume visualisieren“, Beitrag 80.
Übernommen am 14. Dezember 2026 aus Abschnitt C der Übergabenotiz zu
[Issue #29](https://github.com/hartenthaler/hh_contextual_family_tree/issues/29).
Der vollständige Inhalt des dortigen GEDCOM-Codeblocks wurde unverändert übernommen,
einschließlich Zeilenenden, Kopf, Datensatzreihenfolge und Einsenderangabe.

Die Datei enthält unter anderem Volladoption, zwei vollständige Elternpaare,
Adoption innerhalb der Verwandtschaft, ein gleichgeschlechtliches Elternpaar mit
HUSB/WIFE-Rollen, Patchwork, Verwandtenehe und `SEX X`. Die geplanten Fälle und
noch fehlenden Ergänzungen sind in #29 beschrieben. Zusätzliche Fälle kommen in
eine eigene Fixture; `komplex.ged` bleibt unverändert. Automatisierte Tests dafür
entstehen erst bei der Umsetzung von #29; die Datei wird jetzt nicht in die
bestehenden Import-/Referenzläufe eingebunden.

SHA-256 des übernommenen Codeblocks: `badcd647964853e749b969b688d1934af02e9650f789b3acd6810bd0cd516af6`.


## Erweiterte komplexe Familien (`komplex-erweitert.ged`)

Eigenständig importierbare Erweiterung der obigen Ausgangsdatei, erstellt am
14. Dezember 2026 für #29 und #61, am 23. Dezember 2026 für #72 ergänzt. Sie
enthält **59 Personen, 24 Familien und einen Einsender**: alle ursprünglichen Datensätze plus zusätzliche synthetische
Fälle. In der Kopie ist `HEAD:FILE` angepasst; die zusätzlichen Datensätze stehen
vor `TRLR`. `komplex.ged` selbst bleibt bytegetreu erhalten. Der kopierte
webtrees-Quellkopf ist Herkunft der Basis, kein neuer webtrees-Export.

Die folgenden IDs gehören ausschließlich zur Erweiterung:

| Fall | Kind / Familie | Zu klärende Auswertung |
| --- | --- | --- |
| Stiefvateradoption | `X204`, Herkunft `X205`, neue Familie `X206` | `PEDI adopted` mit `ADOP HUSB`; die Mutter bleibt leibliche Mutter |
| Stiefmutteradoption | `X214`, Herkunft `X215`, neue Familie `X216` | `PEDI adopted` mit `ADOP WIFE`; der Vater bleibt leiblicher Vater |
| Pflegekind neben leiblichem Kind | `X224` / `X229`, Familie `X226`; Herkunft `X225` | `foster` und `birth` in derselben Familie auseinanderhalten |
| Rada | `X233`, Familie `X234` | `PEDI rada` als eigene Verknüpfungsart erhalten |
| Sealing | `X243`, Familie `X244` | `PEDI sealing` als eigene Verknüpfungsart erhalten |
| Elternspezifische Importangaben | `X253` / `X255`, Familie `X254` | `_FREL Adopted` / `_MREL Birth` bzw. `_FREL Birth` / `_MREL Foster`; keine pauschale Zuordnung beider Eltern |
| Geschütztes Adoptionsereignis | `X273`, adoptiv `X274`, leiblich `X275` | Öffentlich darstellbare, verstorbene Person; nur `ADOP` hat `RESN confidential`, die FAMC-Verknüpfungen bleiben sichtbar |
| Widerlegte Abstammung (#61) | `X303`, Familie `X305` | `STAT disproven` nicht als biologische Verbindung behandeln |
| Angefochtene Abstammung (#61) | `X304`, Familie `X305` | `STAT challenged` mit entsprechendem Hinweis unterscheiden |
| Bestätigte Abstammung (#61) | `X306`, Familie `X305` | `STAT proven` |
| Geschützte Verknüpfung (#61) | `X307`, Familie `X305` | `STAT disproven` steht unter einem insgesamt mit `RESN confidential` geschützten FAMC-Link |
| Abstammung von zwei Halbgeschwistern (#72) | Wurzelpaar `X410` / `X411`, Familie `X426`; Stammvater `X403` mit `X404` (Familie `X422`) und `X405` (Familie `X423`) | `X403` steht ab zwei Vorfahrengenerationen in zwei Paaren; ab drei Generationen führt vom gemeinsamen Elternpaar `X421` ein Kindersymbol zu beiden Kästen |

**Abgrenzung der geschützten Verknüpfung (#61):** `X307` schützt den vollständigen FAMC-Fakt, nicht
isoliert dessen STAT-Unterzeile. Die Umsetzung von #61 stellt klar: Der Core
prüft die Sichtbarkeit am FAMC-Fakt; STAT ist keine eigenständig geschützte
Standard-Unterangabe. Die Fixture behauptet keine solche Unterfakt-Sichtbarkeit.
Ebenso sind Kennzeichnung und Auswahl sozialer/rechtlicher Elternpaare Vorschläge
für die Abstimmung mit José, keine bereits implementierte CFT-Ausgabe.

Nur eine kurze Strukturprüfung wurde durchgeführt: eindeutige Kennungen,
existierende Verweisziele und beidseitige Personen-/Familienverknüpfungen.
Diese beiden Dateien wurden noch nicht in Gramps/webtrees importiert und sind
nicht in automatische Renderer-/Erwartungstests eingebunden; das folgt mit #29.
Die gezielten Tests für #61 verwenden separate synthetische Datensätze in
`tests/core/ChildLinkageStatusTest.php`.

## Quellreihenfolge für CFT 1.0.0 (#55)

`source-order.ged` ist eine separate synthetische Fixture mit drei Kindern in
CHIL-Reihenfolge: I_ORDER_OLDEST, I_ORDER_MIDDLE, I_ORDER_YOUNGEST. Das mittlere
Kind hat kein Geburtsdatum, aber DEAT 1823 mit AGE 1d. Der Vater nennt zuerst
F_ORDER_FIRST (MARR 1820), danach F_ORDER_SECOND (MARR ohne Datum). Die Reihenfolge
und Randmarken bleiben bei Wurzelwechsel erhalten. `SourceOrderTest` importiert
zusätzlich die unveränderte `komplex.ged` für X116/X118/X126. Deren ursprüngliche
Datei wird nicht modifiziert. [Nachweise](../../docs/upstream-100.md).
