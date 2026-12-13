# Referenz-Harness (CFT-04, Issue #4)

Sichert `compute()` aus dem gepinnten Original `jlmborges/ContextualFamilyTrees` mit Golden-Outputs ab. Nach E-7 (7. Dezember 2026) entfällt CFT-09: kein PHP-Port; der Harness bleibt für Original-Ausführung im Worker (#37) und Upstream-Wechsel erhalten.

Referenz und Browser-Worker verarbeiten **dieselbe PeopleMap**. Der geplante Worker-Vergleich in CFT-38 prüft die Ausgaben feldweise. Damit ist der TreeReader (webtrees → PeopleMap) bewusst vom Test ausgenommen. Er wird über die GEDCOM-Fixture (CFT-03) getestet.

## Gepinnter Stand

| | |
|---|---|
| Upstream-Commit | `c1772e83b9c87a153642bf16578404f9af9fcf07` (Gramplet beta 0.9.3) |
| Datei | `source/CFTGramplet/cft_preprocessing.py` |
| SHA-256 | `2fdfe648357aff93192562fb6b348e3cc984f9424ba781a25d5cd547c32bf133` |

`compare.py` lädt die Datei direkt aus einer Upstream-Checkout. Weicht die Prüfsumme ab, bricht das Skript ab (Exit-Code 2). Einen neueren Stand bewertet man bewusst mit `--allow-unpinned`. Wird er übernommen, werden die Konstanten in `compare.py` und der Eintrag in `docs/upstream.md` aktualisiert und die Änderung im Changelog vermerkt.

Benötigt wird nur Python ≥ 3.10 ohne Zusatzpakete. Das Original hängt in dieser Datei nicht von Gramps ab. Der Harness selbst braucht kein Pyodide. Produktive gepinnte Python-Quellen werden erst mit CFT-38 nach Lizenz-/Sicherheitsprüfung paketiert.

## Aufruf

Die Upstream-Checkout liegt standardmäßig neben `webtrees-modules` in `ContextualFamilyTrees`. Ein anderer Ort wird mit `--upstream` oder `CFT_UPSTREAM` angegeben.

```bash
python3 -I tests/reference/compare.py verify
python3 -I tests/reference/compare.py run     fixtures/x-people.json -o expected/x-rows.json
python3 -I tests/reference/compare.py compare fixtures/x-people.json build/x-rows.php.json
python3 -I tests/reference/compare.py diff    expected/x-rows.json build/x-rows.php.json
python3 -I -m unittest discover -s tests/reference     # Selbsttests
```

| Exit-Code | Bedeutung |
|---|---|
| 0 | gleich / ok |
| 1 | Abweichungen (Liste mit JSON-Pfad, erwartet, tatsächlich) |
| 2 | Bedienfehler, ungültige Eingabe oder Upstream nicht gepinnt |

## Eingabe: `cft-people-map/1`

Die Eingabe bildet die Struktur ab, die `cft_gramps_adapter.py` an `compute()` übergibt. Der PHP-TreeReader exportiert dasselbe Format, ergänzt um zugriffsgeprüfte Wurzelauswahl, Warnungen und Herkunft der Ersatzdaten.

```json
{
  "schema": "cft-people-map/1",
  "root": {"h": "I1", "m": "I2"},
  "generations": 4,
  "reference_year": 2026,
  "params": {"max_age": 95},
  "people": {
    "I1": {
      "id": "I1", "name": "Hans Schmidt", "name_parts": ["Hans", "Schmidt", [["", "Schmidt", ""]]],
      "sex": "M", "alive": "N",
      "birth": {"year": 1900, "month": 2, "day": 14, "end_year": null, "qualifier": "exact", "sort_value": 19000214},
      "death": {"year": 1970, "qualifier": "exact"},
      "life_events": [],
      "father": "I3", "mother": "I4",
      "biological_parent_pairs": [["I3", "I4"]],
      "has_biological_descendants": true,
      "marriages": [{"spouse": "I2", "status": "M", "date": {"year": 1928, "month": 6}, "split": null}]
    }
  }
}
```

- **`generations`** ist die *interne* Generationenzahl von `compute()`: Wurzel = 1, dazu eine Hilfsgeneration. Für g sichtbare Ahnengenerationen wird `g + 2` übergeben.
- **`reference_year`** ist Pflicht, damit die Ergebnisse reproduzierbar bleiben.
- **`params`** ist optional und kann `max_age`, `avg_age`, `wed_age`, `minor_age` und `infant_age` enthalten.
- **Datumsobjekte** haben die Felder `year` (Pflicht), `month`, `day`, `end_year`, `qualifier` (`exact`, `before`, `after`, `range`, `estimated`) und `sort_value`. `sort_value` ordnet nur die Ehen. Ab CFT-05 entspricht der Wert dem Julianischen Tag.
- **`sex`:** `M` (männlich), `F` (weiblich), `O` (other), `U` (unbekannt).
  Der webtrees-Reader bildet ausschließlich sichtbares GEDCOM `SEX X` auf `O` ab;
  fehlende, geschützte oder andere Werte werden `U`. HUSB/WIFE legen die Rollen
  im Paar fest, unabhängig von `sex`.
- **Ehestatus:** `M`, `D`, `A` oder `O`. Nach Entscheidung E-1 setzt der TreeReader `M` nur bei einem `MARR`-Ereignis.
- **Fehlende Eltern** werden als `""` angegeben.

## Ausgabe: `cft-rows/1`

```json
{"schema": "cft-rows/1", "upstream_commit": "c1772e8…", "rows": [ … ], "others": [ … ]}
```

- **`rows`** enthält die Slot-Zeilen von `compute()` mit den **Originalfeldnamen**, z. B. `id`, `ger`, `cas`, `cas_c`, `nasc_h`, `last_m`, `status`, `child_ids`, `cas2d_h`.
- **`others`** enthält die weiteren Ehen. Datumsobjekte erscheinen wie in der Eingabe.

**Vertrag für CFT-09:** Der PHP-`Preprocessor` stellt eine Ausgabe in genau diesem Format bereit, z. B. über ein CLI-Skript `tests/reference/run-php.php <people.json>`. Erst danach bildet `Scene` die Daten auf die englischen Feldnamen des Scene-JSON ab.

**Vergleichsregeln:**

- Ganzzahl und Gleitkommazahl gelten als gleich, wenn sie bis auf 1e-9 übereinstimmen. Das Original mittelt Schätzwerte zu `float`.
- Fehlende und zusätzliche Schlüssel sind Abweichungen.
- `null` ist nicht gleich `0`.
- Bool ist nicht gleich Zahl.

## Fixtures

| Datei | Inhalt |
|---|---|
| `fixtures/sample-people.json` | synthetische Familie über 4 interne Generationen: Ahnenschwund (Paar I14/I15 in zwei Slots), Scheidung, Wiederheirat, Halbgeschwister, nur ein bekannter Elternteil, Kindercodes `a g c s m i n`, Datumsangaben geschätzt, `BEF`, Bereich und fehlend |
| `expected/sample-rows.json` | Ausgabe des gepinnten Originals für diese Fixture |
| `fixtures/cft-test-people.json` | Von beiden echten webtrees-Cores geprüfter Reader-Export der GEDCOM-Fixture, Fokus I_ROOT, G=2, Referenzjahr 2026 |
| `expected/cft-test-rows.json` | Ausgabe des gepinnten Originals für den GEDCOM-Reader-Export |

Die Core-PHPUnit-Suite erzeugt den Reader-Export erneut und vergleicht ihn mit
der eingecheckten Fixture. Für eine bewusste Neubewertung wird der Export aus
`build/cft-test-people.json` übernommen und dessen Golden-Output mit `compare.py run`
neu erzeugt. CFT-38 ergänzt den Vergleich mit der Original-Ausführung im Pyodide-Worker.

Seit #46 liefert webtrees einen optionalen vierten `name_parts`-Bestandteil
für den Rufnamen. Der Harness akzeptiert sowohl die bisherige Dreierform als
auch die Viererform und übernimmt den vierten Wert unverändert an das Original.
Die GEDCOM-Reader-Fixture und ihr Golden-Output enthalten die markierten und
explizit erfassten Rufnamen; die unabhängige Sample-Fixture bleibt unverändert.
