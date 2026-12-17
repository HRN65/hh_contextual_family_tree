# Übersetzungen und Original-Renderer (#18)

Englisch ist die Quellsprache und der normale Rückfall. Deutsch, Niederländisch
sowie Norwegisch (Bokmål `nb` und Nynorsk `nn`) werden als PO/MO gepflegt, mit
einem gemeinsamen POT. Die Locale-Aliasse `de-DE`, `de-AT`,
`de-CH` sowie `nl-NL` und `nl-BE` (auch mit Unterstrich) verwenden den jeweiligen
Sprachkatalog. Niederländisch stammt von [TheDutchJewel](https://github.com/TheDutchJewel),
übernommen aus PR #56. Der Loader prüft Sprachcodes und lädt nur vorhandene MO-Dateien.
Neue Sprachen werden ohne Codeänderung aus `resources/lang` geladen. Die
Paketierung nimmt automatisch sämtliche `.po`-, `.mo`- und `.pot`-Dateien aus
diesem Verzeichnis auf; Sicherungsdateien und andere Dateitypen bleiben außen vor.
Auch Aktualisierung/Kompilierung und CI-Prüfung erfassen alle vorhandenen PO-Dateien.
Für eine neue Sprache genügt es, ihren Katalog dort abzulegen und die passende
MO-Datei zu kompilieren. Fehlende Übersetzungen fallen auf die Quellsprache zurück.

Bokmål und Nynorsk stammen von **HRN**. Zum Release 2.2.6.3 wurden eindeutige
Fehler korrigiert (insbesondere Vorfahr statt Nachkomme, englisches „and“ und
Tippfehler) sowie die 17 noch fehlenden aktuellen Texte je Sprache ergänzt.
Beide Kataloge enthalten nun 127 übersetzte Nachrichten ohne leere oder
fuzzy-Einträge. Platzhalter und kompilierte MO-Dateien sind geprüft;
[Prüfbericht](reports/norwegian-2026-12-18.json). Weitere sprachliche
Verbesserungen durch den Übersetzer sind willkommen.

Im laufenden Modul werden ausschließlich MO-Dateien gelesen. PO-Dateien sind
bearbeitbare Kataloge; `default.pot` ist nur die Vorlage für Übersetzer.

Alle endlichen Modultexte stehen als literale `I18N::translate()`-Aufrufe in PHP
oder PHTML. `tests/extractable-translations.php` und die CI prüfen diese Regel.
JavaScript erhält bereits übersetzte Texte als nicht ausführbare JSON-Daten
aus der Seite. Es gibt keine zweite, separat gepflegte JavaScript-Übersetzung.

```sh
php scripts/update-translations.php /path/to/gettext/bin
```

Das Skript prüft Literalaufrufe, extrahiert PHP/PHTML, führt PO ohne unsichere
automatische Fuzzy-Zuordnung zusammen und kompiliert MO **ohne `--use-fuzzy`**.
Fehlende Übersetzungen und Python-Platzhalter werden zusätzlich in der
Core-Suite geprüft. Neue Oberflächentexte müssen in allen gepflegten Sprachen geprüft
werden, auch bei Ladefehlern, Abbruch und deaktiviertem Renderer.

Für das Original liefert `RendererMessages::labels()` die feste `_`-Tabelle:
Geburts-/Todesabkürzungen, Titel für Paar bzw. Person, Fokuskind-Hinweis und
Erstellungsdatum. `{person}`, `{husband}`, `{wife}` und `{date}` bleiben exakt
erhalten; sie sind Python-Platzhalter, keine PHP-`%s`-Formatzeichen.

Die deutsche Gramps-Datei `po/de-local.po` am CFT-Pin `c311701…` wurde als
Vergleich gelesen: `geb.`, `gest.` und „Erstellt am“ passen unmittelbar.
Der Titel wurde für den Modulnamen als „Kontext-Familienbaum“ formuliert, der
Fokuskind-Hinweis als „Proband ohne Partner“. Es wurde kein kompletter fremder
Katalog ungeprüft übernommen. Die Urheberschaft des Originals steht in den
[Quellenhinweisen](upstream.md).

Deutsch und Englisch wurden über die echte Core-Sprachauswahl auf beiden
laufenden Testinstallationen geprüft. Die vollständigen Renderertexte wurden
mit den getrennten synthetischen Test-Ersatzmodulen geprüft; das reguläre
Modulpaket wartet weiterhin auf Paketierung (#49, umgesetzt) und ausstehende Aktivierung und Runtime-Abnahme (#50).

## Original 0.9.3

Mit #45 ergänzt die Legende „Other“ → „Divers“ und ersetzt „Unknown sex“ durch
„Unknown“ → „Unbekannt“, entsprechend `po/de-local.po` am neuen Pin `c1772e8`.
Diese Texte wurden zunächst als eigene PHP-Übersetzungsaufrufe übernommen.
Mit #44 werden die vier Geschlechtsbegriffe direkt vom Core geliefert (siehe
unten) und aus den eigenen Katalogen entfernt. Der Runtime-Test prüft die
übrigen Original-Legendentexte und benennt die vier Core-Begriffe ausdrücklich;
die Core-Tests prüfen die tatsächliche Weitergabe ihrer Werte.

## Geschlechtsbegriffe aus dem Core (#44)

Die vier Geschlechtsbegriffe der Legende gehören nicht zum Modulkatalog.
`CoreSexLabels` prüft, ob das Core-Enum `Fisharebest\Webtrees\Enums\Sex`
existiert: In 2.3 kommen die Werte aus `Sex::from($code)->label()`, in 2.2 aus
`SexXValue::values()`. Damit verwendet das Modul auch die jeweiligen Core-Kontexte
für unbekanntes Geschlecht und Other, ohne eine parallele Übersetzung zu pflegen.

| Core | Other (X) | Unknown (U), Deutsch |
|---|---|---|
| webtrees 2.2 | Andere | unbekannt |
| webtrees 2.3 | Divers | Unbekannt |

Die Wörterbuchschlüssel für den Original-Renderer bleiben `Male`, `Female`,
`Other`, `Unknown`. Die übersetzten Core-Werte werden über den bestehenden `_`-Hook
weitergereicht. Die vier ehemaligen eigenen POT-/PO-/MO-Einträge sind entfernt;
auch eine kontextfreie Core-Übersetzung wird dadurch nicht mehr überschrieben.

Im geprüften 2.3-Core berücksichtigt der PO-Leser die Übersetzung für Divers
trotz fuzzy-Markierung. Die Core-Tests prüfen die tatsächliche
Bezeichnung in Englisch und Deutsch sowie die Abwesenheit eigener Einträge.
Die Bestätigung oder Änderung der Core-Übersetzung bleibt Sache von Weblate.

## Standardbegriffe aus webtrees (#48)

Wie in den anderen Hartenthaler-Modulen delegiert die lokale Klasse
`Internationalization/MoreI18N` mit `xlate()`/`xlateContext()` an webtrees. Die
Aufrufe verwenden literale Schlüssel, werden aber von Poedit/xgettext nicht in
den Modulkatalog aufgenommen. Der Adapter selbst enthält nur die Weiterleitung.
Die Extraktionsprüfung überspringt diese Weiterleitung und prüft die literalen
Argumente sämtlicher Aufrufer weiterhin. Es gibt keine nachträgliche Löschliste
im Update-Skript und keine Abhängigkeit von einem anderen Modul.

Der gesamte bisherige Katalog wurde mit beiden Core-Katalogen abgeglichen.
18 Begriffe sind migriert: Individual, Loading…, Zoom/Zoom in/Zoom out, Export,
Edit, Place, Husband, Wife, Children, Private, Partner, Show, Cancel, Close,
Settings und Full screen. Die letzten sechs verwenden die tatsächlichen
Core-Schlüssel `Spouse`, `show`, `cancel`, `close`, `Preferences` und
`Enter fullscreen`. Insbesondere ist das großgeschriebene `Spouse` in beiden
Cores neutral als „Partner/in“ übersetzt; das kleingeschriebene `spouse` bedeutet
„Ehepartner“ und wird hier nicht eingesetzt. Es wird kein Geschlechtskontext
für den neutralen Auswahltext erfunden. Der frühere Schlüssel `Partner` fehlt
in beiden Hauptkatalogen, `Show` im geprüften 2.3-Katalog.

Die Dictionary-Schlüssel für den Renderer und die Browser-Interaktion bleiben
unverändert. Standardtexte erhalten den jeweiligen Core-Wert, etwa „Export“
und „Hineinzoomen“. Für Print, Legend, Fit to window und die CFT-Erklärungen
besteht kein entsprechender Standard-Schlüssel in beiden geprüften Katalogen;
sie bleiben mit ihren bestehenden Übersetzungen im Modul. Ebenso bleiben die
Python-Abkürzungen und vollständigen CFT-Platzhaltertexte eigene Nachrichten.

POT und alle PO/MO wurden neu erstellt; die migrierten alten und aktuellen
Core-Schlüssel fehlen in allen Modulkatalogen. Tests prüfen das, die Weitergabe
an Legende/Interaktion, beide Sprachen und den unveränderten Core-Wert beim
Zusammenführen des Modulkatalogs. Die vier Geschlechtsbegriffe bleiben wie in
#44 über die versionsabhängige Core-Domänen-API angebunden.

Nachweise: 63 Core-Tests auf beiden Versionen (1080/1075 Assertions, ein Aura-Skip
auf 2.3), PHPStan Level 8, gettext und 96 geprüfte Literalaufrufe. Der gezielte
Edge-Test bestätigt DE/EN-Beschriftungen einschließlich Partner/in, Export,
Zoom und Abbruch auf beiden laufenden Cores. Reproduktion auf den markierten
lokalen Testservern mit dem regulären Paket:

```powershell
$env:CFT_TEST_VOCABULARY_ONLY = '1'
node tests/browser/runtime.cjs pending
```

Dieser Modus prüft gezielt die Oberfläche ohne Runtime-Assetproben; der normale
Browserlauf behält seine Kompressions-/Cache-Prüfungen bei. Ein dort erneut
beobachteter HTTP 500 für `pyodide.asm.wasm` auf 2.3 bleibt unter #50 offen.
[Prüfbericht](reports/core-vocabulary-2026-12-12.json).

Aktualisierung vom 13. Dezember 2026: Die Paketierung und Runtime-Abnahme aus
#49/#50 sind lokal abgeschlossen; das reguläre ZIP enthält den aktivierten
Renderer mit Modul-Worker. Frühere Hinweise auf fehlende Bindings bzw. eine
noch ausstehende Aktivierung beschreiben den damaligen Stand. Hardware-Messung
auf einem echten schwachen Gerät bleibt #51. [Aktueller Einbindungsstand](runtime-integration.md).
