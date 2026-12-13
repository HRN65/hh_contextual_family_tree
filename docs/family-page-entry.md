# Einstieg auf der Familienseite (#19)

Stand: 8. Dezember 2026. Umgesetzt und in webtrees 2.2.6 sowie dem
gepinnten 2.3-dev-Core geprüft. Der Button funktioniert unabhängig vom
vorgeschlagenen Core-Hook aus #20 und benötigt keine Core-Dateiänderungen.
Die reguläre Diagrammausgabe wartet auf Paketierung (#49, umgesetzt) und ausstehende Aktivierung und Runtime-Abnahme (#50).

## Bedienung und Familienkontext

Eine zugängliche Familienseite bietet unter der Überschrift einen sekundären
Button „Kontext-Familienbaum“. Er öffnet die vorhandene Diagrammseite mit genau
dieser Familie und standardmäßig zwei Vorfahrengenerationen oberhalb der Wurzel.
Bei mehreren Ehen wird damit die angezeigte Familie übernommen; eine andere,
zufällig zuerst gespeicherte Partnerfamilie wird nicht ausgewählt.

Eine unvollständige Familie ohne zwei zugängliche verschiedene Partner erhält
keinen Button, weil sie nach dem geltenden Reader-Vertrag kein vollständiges
Wurzelpaar liefert. Der normale Diagramm-Menüeintrag bleibt unverändert.
Der neue Button wird beim Drucken der Familienseite ausgeblendet.

## Zugriff und Fehlerbehandlung

Das Modul implementiert `ModuleGlobalInterface`. `FamilyPageLink` prüft den
aktuellen serverseitig bestimmten Handler: Aura `handler` in 2.2 bzw.
`controller` in 2.3 müssen exakt dem jeweiligen Core-`FamilyPage` entsprechen.
Es gibt keine Erkennung über URL-Teilstrings, Query-XREFs, Personennamen oder
die Browser-Adresse. Es werden ausschließlich GET-Familienseiten ergänzt.

Die bestehende `VisibilityPolicy` prüft Baum-, Modul-/Diagramm- und
Datensatzzugriff. `FamilyReader` filtert geschützte HUSB-/WIFE-Fakten; der
vorhandene `TreeReader::rootFamilies()` prüft zusätzlich die konkrete
Familienzuordnung und reziproke FAMS-Verknüpfungen. Ist die Verknüpfung eines
Partners geschützt, kann nur der andere tatsächlich zulässige Partner als
Einstieg dienen. Sind beide Verknüpfungen geschützt, erscheint kein Button.

Der Link enthält lediglich erlaubte XREFs, Familie und Generationenzahl. Namen,
Namens-Slugs oder GEDCOM werden nicht zusätzlich ausgegeben. Ein sichtbarer
Datensatz mit geschütztem NAME bleibt auch im generischen Button unbenannt.
Die Diagrammseite und ihr Datenendpunkt prüfen den Zugriff bei Navigation erneut.
Die URL wird vom Core erzeugt, einschließlich Unterverzeichnis/URL-Rewriting.

Unerwartete Fehler des optionalen globalen Hooks führen zu leerer Ausgabe; sie
dürfen keine normale Familienseite oder bestehende Fehlerseite beschädigen.

## Defensive Einfügung

Nur ein zulässiger Familienkontext liefert ein verstecktes Template und die
kleine lokale Datei `family-page.js`. Sie verlangt genau einen Familienblock
`.wt-page-content .wt-family-members` und genau eine Core-Seitenüberschrift.
Dann wird eine eigene Button-Zeile am Anfang dieses Inhaltsblocks eingesetzt.
Überschrift, Personenboxen, Ereignisse und Bearbeitungsmenü werden nicht bewegt
oder umgeschrieben. Wiederholte Ausführung erzeugt keine Duplikate.

Fehlt die Struktur oder ist sie mehrdeutig, wird nur das eigene Template
entfernt. Es gibt keinen breiten Fallback-Selektor oder MutationObserver.
Abweichende Drittanbieter-Layouts können deshalb bewusst ohne Button bleiben.
Andere Seiten erhalten bereits serverseitig weder Template noch Skript.
Das gesamte Renderer-Bundle und Pyodide werden auf der Familienseite nicht geladen.

## Künftiger Core-Hook (#20)

Aktuell existiert der vorgeschlagene Hook in den geprüften Cores nicht. Es wird
keine erwartete Schnittstellensignatur nachgebaut. Der Übergangsweg ist auch
im aktuellen 2.3-dev-Core kompatibel. Ein künftig vorhandenes
`ModuleFamilyChartInterface` allein schaltet den Button nicht ab: Erst wenn
dieses Modul das tatsächliche Interface implementiert, wird der DOM-Weg
unterdrückt. Dadurch fällt der Einstieg bei einem Core-Update nicht ersatzlos weg.
Die eigentliche Hook-Integration bleibt #20.

## Nachweise

- `tests/core/FamilyPageLinkTest.php`: echter Core, genaue Familie und Partner,
  ignorierte Query-Manipulation, Modul-/Baum-/Diagrammzugriff, private Familien,
  private Verknüpfungen, maskierte Namen, unvollständige Paare, andere/defekte
  Requests und Unterverzeichnis/URL-Rewriting.
- `tests/browser/family-entry-dom.cjs`: unveränderte vorhandene Inhalte,
  Platzierung, Duplikatschutz und defensive Behandlung fehlender/mehrdeutiger
  sowie fehlerhafter Seitenstrukturen, ohne laufende webtrees-Installation.
- `tests/browser/family-entry.cjs`: tatsächliche HTML-Routen und globale Hooks
  in beiden lokalen synthetischen Testinstallationen. Alle sechs Core-Themes
  (`webtrees`, `clouds`, `colors`, `fab`, `minimal`, `xenea`), deutscher Button,
  Klick bis zur Diagrammseite und deren Datenendpunkt mit Familie F_MULTI2/
  Partner I_SPOUSE2, Gastzugriff/geschützte und unvollständige Familien,
  andere Seiten, Fehlerseiten und Druckansicht geprüft. Keine Test-Ersatzmodule
  oder vollständige Diagrammausgabe für diese Prüfungen erforderlich.

Ergebnisse: `tests/reports/family-entry-2026-12-08.json`. Die Core-/PHPStan-/
gettext-/ESLint-Prüfungen laufen in der bestehenden CI; die vollständigen
Browserprüfungen bleiben lokal.

Aktualisierung vom 13. Dezember 2026: Die Paketierung und Runtime-Abnahme aus
#49/#50 sind lokal abgeschlossen; das reguläre ZIP enthält den aktivierten
Renderer mit Modul-Worker. Frühere Hinweise auf fehlende Bindings bzw. eine
noch ausstehende Aktivierung beschreiben den damaligen Stand. Hardware-Messung
auf einem echten schwachen Gerät bleibt #51. [Aktueller Einbindungsstand](runtime-integration.md).
