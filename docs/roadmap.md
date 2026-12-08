# Projektplan und GitHub-Issues

Stand: 7. Dezember 2026. E-7 ist für ausschließlich Variante P entschieden.
Die ursprünglichen Arbeitspakete stammen aus Claudes Entwurfskonzept v0.1;
CFT-38 und CFT-39 ersetzen die überholten Port-Pakete.
Die Plan-IDs bleiben stabil; ab CFT-28 ist die GitHub-Nummer um eins kleiner als die Plan-ID.
Alle Issues haben Phasen-Meilensteine, Themenlabels und Abnahmekriterien.
Neue Plan-IDs werden fortlaufend vergeben; maßgeblich sind die expliziten Issue-Links.

## Phase 0

Die vier Grundlagenpakete sind umgesetzt. Prüfverfahren und belegter Umfang
stehen im [Testkonzept](testing.md). Die Gramps-Abweichung für Ereignis-RESN
ist im [Fixture-Handbuch](../tests/fixtures/README.md) dokumentiert.

| Plan-ID | Issue | Arbeitspaket |
|---|---|---|
| CFT-01 | [#1](https://github.com/hartenthaler/hh_contextual_family_tree/issues/1) | Repository und Modulgerüst |
| CFT-02 | [#2](https://github.com/hartenthaler/hh_contextual_family_tree/issues/2) | CI einrichten |
| CFT-03 | [#3](https://github.com/hartenthaler/hh_contextual_family_tree/issues/3) | Testdatensatz cft-test.ged |
| CFT-04 | [#4](https://github.com/hartenthaler/hh_contextual_family_tree/issues/4) | Referenz-Harness |

## Phase 1

Die Daten-Grundlage CFT-05 bis CFT-08 ist umgesetzt; siehe
[Reader-Vertrag](tree-reader.md) und [Core-Tests](testing.md).

| Plan-ID | Issue | Arbeitspaket |
|---|---|---|
| CFT-05 | [#5](https://github.com/hartenthaler/hh_contextual_family_tree/issues/5) | CftDate und Datumsnormalisierung |
| CFT-06 | [#6](https://github.com/hartenthaler/hh_contextual_family_tree/issues/6) | TreeReader: Wurzelauswahl |
| CFT-07 | [#7](https://github.com/hartenthaler/hh_contextual_family_tree/issues/7) | TreeReader: Vorfahren, Kinder und Ehen |
| CFT-08 | [#8](https://github.com/hartenthaler/hh_contextual_family_tree/issues/8) | VisibilityPolicy und Datenschutz im Reader |
| CFT-09 | [#9](https://github.com/hartenthaler/hh_contextual_family_tree/issues/9) | Entfallen nach E-7; geschlossen, kein PHP-Preprocessor |
| CFT-10 | [#10](https://github.com/hartenthaler/hh_contextual_family_tree/issues/10) | ChartData: PeopleMap plus Popover-/Ortsdaten (umgesetzt) |
| CFT-11 | [#11](https://github.com/hartenthaler/hh_contextual_family_tree/issues/11) | ChartPage und Diagramm-Menü (umgesetzt) |
| CFT-12 | [#12](https://github.com/hartenthaler/hh_contextual_family_tree/issues/12) | Durch #37/#38 ersetzt; geschlossen |
| CFT-13 | [#13](https://github.com/hartenthaler/hh_contextual_family_tree/issues/13) | Durch #37/#38 ersetzt; geschlossen |
| CFT-14 | [#14](https://github.com/hartenthaler/hh_contextual_family_tree/issues/14) | Durch #37/#38 ersetzt; geschlossen |
| CFT-15 | [#15](https://github.com/hartenthaler/hh_contextual_family_tree/issues/15) | Viewport und Interaktion |
| CFT-16 | [#16](https://github.com/hartenthaler/hh_contextual_family_tree/issues/16) | Legende |
| CFT-17 | [#17](https://github.com/hartenthaler/hh_contextual_family_tree/issues/17) | SVG-Export |
| CFT-18 | [#18](https://github.com/hartenthaler/hh_contextual_family_tree/issues/18) | Übersetzungen Deutsch und Englisch (umgesetzt) |
| CFT-37 | [#36](https://github.com/hartenthaler/hh_contextual_family_tree/issues/36) | Machbarkeit geprüft; E-7 entschieden: P; Lizenz/Sicherheit/schwaches Gerät noch offen |
| CFT-38 | [#37](https://github.com/hartenthaler/hh_contextual_family_tree/issues/37) | Runtime/Worker vorbereitet; Ersatzmodule und vollständige Abnahme noch offen |
| CFT-39 | [#38](https://github.com/hartenthaler/hh_contextual_family_tree/issues/38) | Interaktionsschicht über Original-Hit-Regionen |

#10 ist umgesetzt. Reihenfolge nach der neuen Übergabe: #37 (Asset-Route,
Kompression, Paketierung, Worker-Adapter und Anbindung, ohne ungeprüfte
Gramps-Connect-Ersatzmodule im Produkt) → #18 → #38/#15 → #16/#17.
E-8 akzeptiert die gebündelte Pyodide-Laufzeit und das größere Paket.
Lizenz-/Sicherheitsprüfung aus #36 bleibt Voraussetzung für die produktive
Ersatzmodul-Übernahme. #22 ergänzt nur Hinweis/Popover-Aktion; Farben in
#24/#28 bleiben ein Vorschlag. PDF beginnt mit Browser-Druck (#25).

## Phase 2

| Plan-ID | Issue | Arbeitspaket |
|---|---|---|
| CFT-19 | [#19](https://github.com/hartenthaler/hh_contextual_family_tree/issues/19) | Familienseiten-Button: Variante B |
| CFT-20 | [#20](https://github.com/hartenthaler/hh_contextual_family_tree/issues/20) | Upstream-Vorschlag für einen Familienseiten-Hook |
| CFT-21 | [#21](https://github.com/hartenthaler/hh_contextual_family_tree/issues/21) | Orts-Icon und Orts-Popup |
| CFT-22 | [#22](https://github.com/hartenthaler/hh_contextual_family_tree/issues/22) | Fokuskind |
| CFT-23 | [#23](https://github.com/hartenthaler/hh_contextual_family_tree/issues/23) | Durch #37/#38 ersetzt; Original-Routing bleibt erhalten |
| CFT-24 | [#24](https://github.com/hartenthaler/hh_contextual_family_tree/issues/24) | Administrator- und Nutzereinstellungen |
| CFT-25 | [#25](https://github.com/hartenthaler/hh_contextual_family_tree/issues/25) | PNG- und PDF-Export |
| CFT-26 | [#26](https://github.com/hartenthaler/hh_contextual_family_tree/issues/26) | Tab auf der Personenseite |
| CFT-28 | [#27](https://github.com/hartenthaler/hh_contextual_family_tree/issues/27) | Abgleich mit hh_privacy_assistant |
| CFT-29 | [#28](https://github.com/hartenthaler/hh_contextual_family_tree/issues/28) | Themes, Dunkelmodus und Barrierearmut |

## Phase 3

| Plan-ID | Issue | Arbeitspaket |
|---|---|---|
| CFT-30 | [#29](https://github.com/hartenthaler/hh_contextual_family_tree/issues/29) | Konzept für Adoptiv- und Pflegefamilien |
| CFT-31 | [#30](https://github.com/hartenthaler/hh_contextual_family_tree/issues/30) | Adoptiv- und Pflegefamilien umsetzen |
| CFT-32 | [#31](https://github.com/hartenthaler/hh_contextual_family_tree/issues/31) | Optionale Zeitachse |
| CFT-33 | [#32](https://github.com/hartenthaler/hh_contextual_family_tree/issues/32) | Annotationen |
| CFT-34 | [#33](https://github.com/hartenthaler/hh_contextual_family_tree/issues/33) | Performance bei großen Bäumen |

## Querschnitt

| Plan-ID | Issue | Arbeitspaket |
|---|---|---|
| CFT-35 | [#34](https://github.com/hartenthaler/hh_contextual_family_tree/issues/34) | Koordination mit dem Autor |
| CFT-36 | [#35](https://github.com/hartenthaler/hh_contextual_family_tree/issues/35) | Nutzer- und Entwicklerdokumentation |

Modulbasis, Reader, Datenschutz, ChartPage, CI und Referenztests sind umgesetzt.
Die Runtime und Renderer-Anbindung sind vorbereitet; reguläres Zeichnen wartet auf die offenen Voraussetzungen aus #36/#37.
Die maschinenlesbare Übernahme mit Kriterien steht in [issues.json](issues.json).

Stand #37/#18 vom 8. Dezember: Runtime, Kompression, Worker-Anbindung und
Übersetzungen sind implementiert und mit getrennten lokalen Test-Ersatzmodulen
geprüft. #18 ist fertig; #37 bleibt für GPL-Veröffentlichung, Sicherheitsnachprüfung
und echte schwache Hardware offen. Noch kein reguläres Diagramm auf einem
eigenen Server. [Details und Uploadumfang](runtime-integration.md).

## Umsetzung #38 und #15 (8. Dezember 2026)

Personen-/Kind-Interaktion und danach die Ansichtssteuerung sind
implementiert; siehe [Bedienung und Nachweise](interaction.md). Beide bauen
auf dem Original-SVG auf. Die Freigabe der Ersatzmodule aus #36/#37 ist
weiterhin offen; das reguläre Paket zeichnet noch nicht.

## Umsetzung #16 und #17 (8. Dezember 2026)

Legende und vollständiger SVG-/PNG-Export mit optionaler Legende und Druckansicht
sind umgesetzt. Nach Abschluss von #38/#15 sind dies die letzten beiden
regulären Phase-1-Arbeitspakete; die Abnahme-/Lizenz-/Sicherheitsvoraussetzungen
in #36/#37 bleiben offen. PNG und die grundlegende Druckansicht aus #25 sind
vorgezogen; die weitergehende PDF-Prüfung bleibt Phase 2.

## Familienseiten-Einstieg für webtrees 2.2

#19 ist unabhängig von Gregs Antwort umgesetzt: Familienseiten-Button
über ModuleGlobalInterface/JavaScript, ohne Core-Dateien zu verändern. Route,
Zugriff und tatsächliche Familienzuordnung sind in beiden Cores sowie sechs
Standard-Themes geprüft; andere Seiten und Fehlerseiten bleiben unverändert.
Siehe [Familienseiten-Einstieg](family-page-entry.md).
#20 bleibt für den möglichen Core-Hook in 2.3 offen. Danach bieten sich #21
(Orts-Popup) und #22 (Fokuskind-Aktion) an.
