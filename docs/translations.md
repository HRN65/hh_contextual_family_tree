# Übersetzungen: Deutsch, Englisch und Original-Renderer (#18)

Englisch ist die Quellsprache und der normale Rückfall. Deutsch wird als
PO/POT/MO gepflegt; die Locale-Aliasse `de-DE`, `de-AT`, `de-CH` und entsprechende
Unterstrichformen verwenden denselben geprüften deutschen Katalog.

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
Core-Suite geprüft. Neue Oberflächentexte müssen in beiden Sprachen geprüft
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
Modulpaket wartet weiterhin auf Paketierung/Aktivierung (#49) und Runtime-Abnahme (#50).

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
