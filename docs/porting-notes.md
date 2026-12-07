# Historische Portanalyse und weiterhin gültiger PeopleMap-Vertrag

Stand: 6. Dezember 2026 · Upstream `c31170180e39a8dad9c0ac0f92847e2b61d234c5`
Seit E-7 vom 7. Dezember 2026 wird kein PHP-Preprocessor umgesetzt (#9 entfällt).
Abschnitt 1 bleibt historische Analyse der verworfenen Variante J. PeopleMap-
Reihenfolge, Generationenzählung und Original-Schnittstellen bleiben für Reader,
Referenz-Harness und Pyodide-Einbindung (#37) relevant.

Alle Punkte sind am gepinnten Python-Code bzw. an webtrees `main` (2.3.0-dev, `c0db2df`) geprüft, nicht aus der Doku übernommen.

## 1. Python-Semantik, die PHP anders behandelt

| Stelle (`cft_preprocessing.py`) | Python | Falle in PHP | Lösung |
|---|---|---|---|
| `year(value, 3)`, Z. 50: Mitte eines Datumsbereichs | `round()` rundet **halbe Werte zur geraden Zahl**: `round(1867.5)` = 1868, `round(1868.5)` = 1868 | `round(1868.5)` = 1869 | `round($x, 0, PHP_ROUND_HALF_EVEN)` |
| `adjust_spouses()`, Z. 218 | `/` liefert immer `float` | `(1880+1882)/2` liefert `int` | Harness akzeptiert int = float. Für Konsistenz `/ 2.0` verwenden |
| `children`-Sortierung, Z. 285 | `sorted()` ist stabil, Schlüssel `(Geburt fehlt, Jahr, Monat)` | `usort()` ist seit PHP 8.0 stabil | Gleichstände behalten die **Einfügereihenfolge der PeopleMap** |
| `other_marriages()`, Z. 97 | stabile Sortierung nach `marriage_date_key` (fehlende Daten zuletzt) | wie oben | Schlüssel als Tupelvergleich mit `<=>` auf Arrays |
| `max(evidence, default=None)`, `max(known_births)` | | `max([])` wirft `ValueError` | leere Listen vorher abfangen |
| `cas_before_*`, Z. 277 | `sum()` über Bool-Werte ergibt `int` | | explizit zählen |
| Wahrheitswerte | `''`, `None`, `0`, leere Listen sind falsy; ein `CFTDate` ist **immer** truthy (Z. 263: `not marriage['split']`) | `0`, `'0'` und `[]` sind in PHP falsy, ein Objekt ist truthy | Bedingungen ausdrücklich mit `=== null` bzw. `=== ''` formulieren |
| `alive.upper()` mit `TRUE`/`1`/`FALSE`/`0` | Altlasten des Originals | | ebenfalls normalisieren, auch wenn der TreeReader nur `Y`/`N` liefert |

## 2. Reihenfolge der PeopleMap ist Teil des Vertrags

- Der Gramps-Adapter fügt Personen **nach Handle sortiert** ein (`for handle in sorted(required)`). `compute()` sammelt die Kinder in der Iterationsreihenfolge von `people.values()`. Bei gleichen Geburtsdaten entscheidet diese Reihenfolge über die Position in der Kinderleiste.
- **Der TreeReader** muss deshalb eine **deterministische** Reihenfolge festlegen. Vorschlag: XREF in natürlicher Sortierung (`strnatcmp`). Die Reihenfolge wird in der exportierten PeopleMap beibehalten.
- **PHP-Falle:** `json_decode(..., true)` behält die Reihenfolge. Rein numerische XREFs (z. B. `"123"`) werden aber zu `int`-Schlüsseln. Beim Einlesen im Harness-CLI deshalb mit `JSON_OBJECT_AS_ARRAY` dekodieren und die Schlüssel als `(string)` behandeln, oder die Map als Liste von Personen führen.

## 3. Generationenzählung

| Ebene | Wurzel | Bedeutung |
|---|---|---|
| UI / URL `generations` = g | Generation 0 | g sichtbare Ahnengenerationen (1–6) |
| `compute(generations = g + 2)` | Generation 1 | inklusive einer Hilfsgeneration für die Linienanker |
| TreeReader-Leseumfang | | `g + 1` Ebenen über der Wurzel (wie `ScopedReader.read(active, generations)` mit den intern angeforderten Generationen) |

`compute()` liefert genau `2^(g+2) − 1` Slots, auch leere. Die Layout-Funktion des Originals prüft diese Anzahl (`layout_for`: `len(rows) == 2 ** (n + 1) - 1` mit n = g + 1).

## 4. Fachliche Regeln, die leicht verloren gehen

- **Kinder eines Paares** sind alle Personen, deren `biological_parent_pairs` das Paar `(Vater, Mutter)` enthält. Teilpaare mit `''` für einen Elternteil sind eigene Schlüssel. Ein Kind eines Teilpaares (nur Vater bekannt) erscheint **nicht** beim vollständigen Paar und umgekehrt.
- **`descendant_ids`** umfasst alle Personen mit `has_biological_descendants` **plus** alle, die als Elternteil in irgendeinem `biological_parent_pairs` vorkommen.
- **Präzedenz der Kindercodes:** `a` (genau der Vorfahr dieses Slots, `ancestor_id`) > `g` > `c` (hat überhaupt eine Ehe, egal welcher Status) > Sterbealter oder Lebenszeichen.
- Code **`c`** prüft `child['marriages']` auf Nichtleere. Eine Familie mit Status `O` (ohne `MARR`, E-1) zählt also **auch** als Partner. Der TreeReader muss solche Familien deshalb in `marriages` aufnehmen.
- **`other_marriages()`** zählt nur Status `M`, `D` und `A`. Familien mit `O` erzeugen keine Strichmarken.
- **Leere Slots** werden auch dann fortgeführt, wenn ein Elternteil fehlt: Die Kinder-Slots `2k` und `2k+1` werden immer angelegt.
- **Ersatzdaten** setzt der Adapter. `compute()` sieht nur `birth`/`death`. Die Flags `birth_fallback` und `death_fallback` braucht `compute()` nicht. Sie dienen nur der Detailanzeige.
- **`reference_year`** ist im Original `date.today().year`. Im Modul wird es einmal pro Request bestimmt und ins Scene-JSON geschrieben. In Tests ist es immer fest vorgegeben.

## 5. Verhalten, das bewusst abweicht

| Original | Modul | Grund |
|---|---|---|
| `tree_geometry()` wirft `ValueError`, wenn ein Nachkomme nicht genau einmal in `child_ids` vorkommt | Kante entfällt, Eintrag in `warnings[]` | ein Diagramm in der Web-Oberfläche darf nicht abbrechen (Entwurf 3.4) |
| Ehestatus `M` auch ohne Heiratsereignis (Gramps-Familientyp MARRIED) | `M` nur bei `MARR` (E-1) | GEDCOM kennt keinen Familientyp |
| keine Sichtbarkeitsprüfung | `VisibilityPolicy` im TreeReader | D-01–D-05 |

Die Abweichungen betreffen den Adapter bzw. Renderer, **nicht** `compute()`. Der Referenzvergleich bleibt damit feldgleich.

## 6. Geprüfte webtrees-APIs (main, 2.3.0-dev)

| Zweck | API |
|---|---|
| Leibliche Abstammung | `$individual->facts(['FAMC'])`, je Fakt `attribute('PEDI')` und `target()`. Leer bedeutet leiblich. Konstanten in `PedigreeLinkageType::VALUE_BIRTH`, `VALUE_ADOPTED`, `VALUE_FOSTER`, `VALUE_SEALING`, `VALUE_RADA` (vgl. `Individual::getChildFamilyLabel()`) |
| Familien | `Individual::childFamilies(?AccessLevel)`, `spouseFamilies(?AccessLevel)`, `childStepFamilies()` |
| Daten | `Individual::getBirthDate()` und `getDeathDate()` liefern `Date`. `isDead()` arbeitet mit Heuristik und ist nur als Zusatzsignal zu verwenden |
| Sichtbarkeit | `GedcomRecord::canShow(?AccessLevel)`, `canShowName(?AccessLevel)` |
| Route registrieren | wie `PedigreeChartModule::boot()`: `Registry::routeFactory()->routeMap()->add(ROUTE_URL, static::class, [AuthNotRobot::class])`, URL über `route(static::class, [...])` |
| Aktueller Request in Modul-Hooks | `Registry::container()->get(ServerRequestInterface::class)` (so in `ChartsMenuModule`) |
| Familienseite | Route `'/family/{xref}{/slug}'` → `FamilyPage::class`. `family-page.phtml` hat **keinen** Modul-Hook. Variante B nutzt deshalb `bodyContent()` |
| Route-Objekt | `Validator::attributes($request)->route()` |
