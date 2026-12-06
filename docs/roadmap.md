# Projektplan und GitHub-Issues

Stand: 6. Dezember 2026. CFT-37 ergänzt nach der [Gramps-Connect-Analyse](gramps-connect-analysis.md). Die ursprünglichen 35 Arbeitspakete stammen aus Claudes Entwurfskonzept v0.1.
Das ursprüngliche Paket CFT-27 zur Großfamilien-Verlinkung entfällt auf Wunsch des Maintainers.
Die Plan-IDs bleiben stabil; GitHub-Nummern ab CFT-28 sind deshalb um eins kleiner.
Alle Issues haben Phasen-Meilensteine, Themenlabels und Abnahmekriterien.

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
| CFT-09 | [#9](https://github.com/hartenthaler/hh_contextual_family_tree/issues/9) | Preprocessor-Port |
| CFT-10 | [#10](https://github.com/hartenthaler/hh_contextual_family_tree/issues/10) | ChartData-Endpunkt und Scene-JSON |
| CFT-11 | [#11](https://github.com/hartenthaler/hh_contextual_family_tree/issues/11) | ChartPage und Diagramm-Menü |
| CFT-12 | [#12](https://github.com/hartenthaler/hh_contextual_family_tree/issues/12) | Layout-Port |
| CFT-13 | [#13](https://github.com/hartenthaler/hh_contextual_family_tree/issues/13) | SVG-Renderer |
| CFT-14 | [#14](https://github.com/hartenthaler/hh_contextual_family_tree/issues/14) | Kanten und Grundrouting |
| CFT-15 | [#15](https://github.com/hartenthaler/hh_contextual_family_tree/issues/15) | Viewport und Interaktion |
| CFT-16 | [#16](https://github.com/hartenthaler/hh_contextual_family_tree/issues/16) | Legende |
| CFT-17 | [#17](https://github.com/hartenthaler/hh_contextual_family_tree/issues/17) | SVG-Export |
| CFT-18 | [#18](https://github.com/hartenthaler/hh_contextual_family_tree/issues/18) | Übersetzungen Deutsch und Englisch |
| CFT-37 | [#36](https://github.com/hartenthaler/hh_contextual_family_tree/issues/36) | Machbarkeitstest: Original-Renderer per Pyodide (E-7), vor CFT-12 |

## Phase 2

| Plan-ID | Issue | Arbeitspaket |
|---|---|---|
| CFT-19 | [#19](https://github.com/hartenthaler/hh_contextual_family_tree/issues/19) | Familienseiten-Button: Variante B |
| CFT-20 | [#20](https://github.com/hartenthaler/hh_contextual_family_tree/issues/20) | Upstream-Vorschlag für einen Familienseiten-Hook |
| CFT-21 | [#21](https://github.com/hartenthaler/hh_contextual_family_tree/issues/21) | Orts-Icon und Orts-Popup |
| CFT-22 | [#22](https://github.com/hartenthaler/hh_contextual_family_tree/issues/22) | Fokuskind |
| CFT-23 | [#23](https://github.com/hartenthaler/hh_contextual_family_tree/issues/23) | Kurvenrouting-Feinschliff |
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

Die Modulbasis und einfachen Prüfungen sind angelegt; das Diagramm selbst ist noch nicht implementiert.
Vollständige CI, Testdaten, Referenztests und die weiteren Phasen bleiben nachvollziehbar in den Issues offen.
Die maschinenlesbare Übernahme mit Kriterien steht in [issues.json](issues.json).
