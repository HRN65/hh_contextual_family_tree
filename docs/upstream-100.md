# Übernahme von CFT 1.0.0

## Quellen und Grenzen

Original: `jlmborges/ContextualFamilyTrees`, stabiler Release-Commit
`874dbbf513e51b382c01f23f9340b36065e62b79` vom 16. Dezember 2026.
Die beiden Python-Module sind bytegleich übernommen. `cft_gramps_adapter.py`
dient nur als Semantikreferenz für den PHP-Reader und wird nicht ausgeführt.
Der Folge-Commit `a0d6e09` betrifft laut Übergabe nur die Hilfedokumente und
ist nicht Bestandteil dieses Pins.

| Datei | SHA-256 |
|---|---|
| `cft_preprocessing.py` | `ea46d8e0ffc6b5c2e5111c163834d52315f3195640823f1ab9050ffab9a908ad` |
| `cft_cairo_renderer.py` | `00265c79a077a7e47c8aded59bb15eaefd0e633678315b2d00375da3fc98c9a6` |
| `cft_gramps_adapter.py` (Referenz) | `47a6cfc225ea2777bfb91e545e7dcb60e2d915f4f25b73d17b5b938a0959f117` |

Dougs GPL-Stand-ins, Pyodide-Version und Datenschutzregeln bleiben unverändert.
Die Obergrenze bleibt sechs Ahnengenerationen; auch CFT 1.0.0 begrenzt die
sichtbaren Ebenen auf sieben einschließlich Wurzelfamilie.

## Reihenfolge und JSON-Vertrag (#55)

`cft-people-map/1` bleibt bestehen und erhält optionale Felder je Person:

- `parent_family_handle`: die freigegebene Familie des gewählten biologischen
  Elternpaars, auch bei nur einem sichtbaren Elternteil; andernfalls `null`.
- `families`: freigegebene eigene Familien in FAMS-Reihenfolge, mit `handle`,
  `id`, sichtbaren `father`/`mother`, Datum, Trennung, Status und
  `child_order_by_parents: [{father, mother, children: [...]}]`.

Die Kinderliste folgt den sichtbaren biologischen CHIL-Verknüpfungen der Familie.
PEDI- und STAT-Prüfungen gelten bereits: `disproven` wird ausgeschlossen;
`challenged` bleibt mit bestehendem Popup-Hinweis erhalten. Verborgene Fakten
und Verknüpfungen werden nicht aus Rohdaten rekonstruiert. Private Kinder dürfen
nur nach der bisherigen Core-Regel als anonyme Symbole erscheinen. Sie fehlen
in den übertragenen Reihenfolgelisten und werden ohne ursprüngliche Position
nach den sichtbaren Kindern angefügt.

`adapter.py` übersetzt die JSON-Liste vor `compute()` in ein Dictionary mit
Tupel-Schlüsseln, wandelt Familien-Datumswerte um und gibt die ausgewählte
Wurzelfamilie als `root_family_handle` weiter. Alte Eingaben ohne `families`
bleiben lesbar und verwenden die chronologische Rückfallregel des Originals.
Der Browser akzeptiert die optionalen Felder mit seinem bestehenden `/1`-Vertrag.

Die Wurzelauswahl verwendet FAMS statt Heiratsdatum. Für die Kombination beider
Partnerlisten ist `FamilyOrder::merge()` vom Original abgeleitet: kompatible
Folgen werden zusammengeführt, bei Konflikten hat die aktive Person Vorrang.
Ist sie nicht Partner der ausgewählten Familie, gilt die HUSB-/WIFE-Reihenfolge.
Unerreichbare oder geschützte Familien bleiben ausgeschlossen.

Familienmarken nutzen `family_before_*`/`family_after_*`. Die alten
chronologischen Heiratsfelder bleiben für zeitliche Geometrie und Rückwärtskompatibilität
erhalten. Die chronologische Ereignisliste im Popup wird nicht verändert.

## Optionen und Namenslängen (#64)

- Ungesetzter Standard für `name_length`: 25, Bereich weiterhin 4–30.
- Explizit gespeicherte Admin-/Nutzerwerte bleiben bestehen.
- `box_width_factor`: 0,5–3,0, Schritt 0,1, Standard 1,0; Hilfe aus dem Original.
- `long_return_offset_x` und `_y`: −1 bis +1, Schritt 0,05, Standard 0,0.
- Der Renderer verwendet die originalen Generationsfaktoren 1,5/1,35/1,2/1,0.

Der frühere Automatik-Entwurf aus `64-name-length.md` entfällt. Eine
Schnelleinstellung für Wortlänge und Kartenbreite wird später neu bewertet;
sie wurde hier nicht ergänzt. #64 ist inzwischen auf Wunsch des Maintainers geschlossen:
Die Verbesserungen aus CFT 1.0.0 lösen das gemeldete Problem vorerst ausreichend.

Die geänderten Legendenbegriffe beziehen sich auf Familien statt nur auf Heiraten.
Der neue Hinweis auf weitere Vorfahren wird über den `_`-Hook übersetzt.
POT und alle vorhandenen PO/MO sind synchronisiert; neue deutsche/niederländische
Texte sind ergänzt. Bei der ursprünglichen Integrationsabnahme fehlende norwegische
Texte wurden für Modul-Release 2.2.6.3 ergänzt und die gröbsten Fehler korrigiert;
der damalige Prüfbericht hält den früheren Stand fest.

## Referenzunterschiede und gezielte Abnahme

- Legacy-Eingabe `sample-people`: unveränderte Zeilen/zusätzliche Heiraten;
  nur der referenzierte Upstream-Commit ändert sich.
- `cft-test-people`: freigegebene Familienfelder ergänzt; 20 neue
  `family_before_*`/`family_after_*`-Werte in fünf belegten Paarzeilen.
  Sonstige bisherige Zeilenfelder und zusätzliche Heiraten bleiben identisch.
- `source-order.ged`: drei Kinder, mittleres ohne Geburt, mit `DEAT AGE 1d`.
  Die Reihenfolge bleibt ältestes/mittleres/jüngstes Kind; das mittlere Symbol
  bleibt als verstorbenes Kleinkind erhalten. Die zweite Verbindung ohne
  Heiratsdatum bekommt die Familienmarken gemäß FAMS, auch bei Wurzelwechsel.
- `komplex.ged`: X116 meldet X118 vor X126; am Wurzelpaar X118 stehen
  entsprechend null vorherige und eine nachfolgende Familie trotz abweichender Daten.
- Konfligierende Partnerreihenfolgen, partielle Elternschaft, STAT und bisherige
  Sichtbarkeitsregeln sind gezielt geprüft.

Prüfbericht: [reports/upstream-100.json](reports/upstream-100.json).
Der lokale Edge/Pyodide-Nachtest umfasst acht ausgewählte Optionsprofile
(Standard, neue Breiten-/Rückkehrpfeilgrenzen, kombinierte Maximalwerte), beide
Referenzen bei zwei/sechs Generationen sowie Reihenfolge-, Escaping-, Rollen-
und SVG-Sicherheitsfälle. Keine vollständige 66-Profil-Matrix und kein
Produktivservertest. Die reguläre CI behält die vollständige Optionsmatrix.

Der Nachtest korrigiert außerdem zwei seit #62 veraltete Testannahmen:
Der Test-Worker übergibt den Fortschritts-Callback an `initialize()`, und die
Paketprüfung erwartet auch das Admin-Selbsttest-Skript. Produktive Startdiagnosen
und deren Datenschutz werden dadurch nicht geändert.
