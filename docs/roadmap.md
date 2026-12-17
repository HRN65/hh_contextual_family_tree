# Projektplan und GitHub-Issues

## Aktueller Stand CFT 1.0.0 – 17. Dezember 2026

#55 ist umgesetzt: stabile Originaldateien, Quellreihenfolgen für Kinder/Familien,
aktive Partnerpriorität und Familienmarken sind gezielt nachgewiesen.
#64 bleibt für die Grundsatzfrage offen; Standard 25 und Kartenbreitenfaktor
sind übernommen. Der Automatik-Plan entfällt, die Schnelleinstellung wird später
neu bewertet. Die soziale/rechtliche Erweiterung (#29/#30, Original-Issue #2)
bleibt separat in Abstimmung. [Details und Prüfgrenzen](upstream-100.md).

Die folgenden datierten Abschnitte bewahren den damaligen Planungsstand.

## Phase 2 completion order

Verbindlicher Arbeitsplan vom 13. Dezember 2026; ersetzt die historischen
Reihenfolgen weiter unten. #46, #47 und #43 sind umgesetzt. #35 dokumentiert den
aktuellen nutzbaren Stand auf Deutsch und Englisch.

1. **Datenschutzabgleich #27 — abgeschlossen:** Core-Rechte vor/nach RESN-Änderung
   gezielt geprüft; optionale Datenschutzhinweise dokumentiert, keine Modulabhängigkeit.
2. **Gemeldete Darstellungsfehler #52, #53, #54:** fehlendes früh verstorbenes Kind
   zunächst synthetisch reproduzieren; danach Popup-Ereignisse chronologisch und
   Ereignis/Datum vor dem Partner anzeigen. Diese Popups gehören zum webtrees-Modul.
3. **Einstellungen #39 → #24 — umgesetzt:** gemeinsame Admin-Seite mit
   Button-Schalter, persönliche Optionen mit Reset und vier Modulfarben.
   [Bedienung und gezielte Prüfungen](settings.md).
4. **Bedienfunktionen #22 → #21 — abgeschlossen:** Fokuskind-Aktion und
   konfigurierbare Ortsanzeige sind veröffentlicht. #26 (Personentab) ist umgesetzt; [Bedienung und Prüfung](person-tab.md).
5. **Exportabnahme #25 — abgeschlossen:** vorhandenen PNG-Export weiterverwenden;
   Druckeinpassung korrigiert und vier echte Edge-/Chrome-PDFs gezielt geprüft.
   [Nachweis und Grenzen](legend-export.md#drucken-und-pdf-25).

**Maintainer-Entscheidung:** #20 (Core-Hook, wartet auf Greg) und #28 (Themes,
Dunkelmodus und Barrierearmut) sind in Phase 3 verschoben. Sie blockieren den
Phase-2-Exportabschluss nicht. #55 wartet nach Josés Zustimmung auf das nächste stabile CFT-Release;
#51 bleibt eine unabhängige Hardware-Messung.

Neue Rückmeldungen:

| Issue | Nächste Untersuchung |
|---|---|
| [#52](https://github.com/hartenthaler/hh_contextual_family_tree/issues/52) | Fehlendes Kind ohne Vornamen, nach einem Tag verstorben |
| [#53](https://github.com/hartenthaler/hh_contextual_family_tree/issues/53) | Chronologische Popup-Ereignisse |
| [#54](https://github.com/hartenthaler/hh_contextual_family_tree/issues/54) | Ereignis/Datum vor Partnernamen im Popup |

**Unabhängige externe Themen:** #20 wartet auf Gregs Antwort in
[webtrees #5584](https://github.com/fisharebest/webtrees/issues/5584). Das blockiert
nicht die weitere Arbeit für 2.2; der bestehende Button bleibt der Einstieg.
#36 ist abgeschlossen. Die Messung auf schwacher Hardware ist ausschließlich
die unabhängige Aufgabe #51 und keine Voraussetzung für Phase 2 oder Freigaben.
Phase 3 (#29–#33) bleibt gesondert: soziale Familien, Zeitachse, Annotationen und
Skalierung großer Bäume in Abstimmung mit José und Doug.

## Historischer Plan und Umsetzungsnachweise

Die folgenden datierten Abschnitte halten den damaligen Stand fest. Aussagen
über noch gesperrte Bindings oder fehlendes reguläres Rendering sind überholt:
Die GPL-Bindings sind paketiert und aktiv, der Servertest war erfolgreich.

## Aktueller Runtime-Stand (13. Dezember 2026)

#49 und #50 sind lokal umgesetzt und technisch abgenommen: GPL-Stand-ins im
regulären ZIP, expliziter Modul-Worker, unveränderte CSP und geklärter lokaler
HTTP-500-Befund (fehlendes fileinfo). Der Renderer ist im Paket aktiviert.
#36 ist abgeschlossen; #51 bleibt unabhängig und ohne Blockadewirkung offen.
Die nachfolgende Aufteilung dokumentiert den Auftrag vom 12. Dezember.

#37 ist als umgesetzte Runtime-Grundlage abgeschlossen. Dougs GPL-Freigabe ist
veröffentlicht und geprüft. Die übertragenen Aufgaben haben eigene Issues:

| Issue | Umfang und Status |
|---|---|
| [#49](https://github.com/hartenthaler/hh_contextual_family_tree/issues/49) | GPL-Bindings mit Herkunft/Lizenzen paketieren, Prüfsummen aktualisieren, Renderer aktiviert und im regulären ZIP geprüft; umgesetzt |
| [#50](https://github.com/hartenthaler/hh_contextual_family_tree/issues/50) | Runtime-/Sicherheitsabnahme, explizite Worker-/CSP-Lösung und geklärter lokaler Asset-HTTP-500 (fileinfo); umgesetzt |
| [#51](https://github.com/hartenthaler/hh_contextual_family_tree/issues/51) | Wiederholte Performance-/Speichermessungen auf echter älterer/schwacher Hardware |

Die GPL-Bindings aus #49 sind paketiert und nach #50 im regulären ZIP aktiviert
(`renderer_ready: true`). #36 ist abgeschlossen; #51 ist keine Voraussetzung. Frühere datierte Umsetzungsabschnitte unten dokumentieren ihren damaligen
Stand; ihre Verweise auf die Lizenzblockade sind durch diese Aufteilung abgelöst.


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
| CFT-37 | [#36](https://github.com/hartenthaler/hh_contextual_family_tree/issues/36) | Abgeschlossen: Machbarkeit, GPL und Runtime geprüft; Messung #51 unabhängig |
| CFT-38 | [#37](https://github.com/hartenthaler/hh_contextual_family_tree/issues/37) | Runtime-Grundlage abgeschlossen; Restaufgaben nach #49/#50/#51 übertragen |
| CFT-39 | [#38](https://github.com/hartenthaler/hh_contextual_family_tree/issues/38) | Interaktionsschicht über Original-Hit-Regionen |

Die verbindliche weitere Reihenfolge steht unten im Arbeitsplan vom 9. Dezember.

## Phase 2

| Plan-ID | Issue | Arbeitspaket |
|---|---|---|
| CFT-19 | [#19](https://github.com/hartenthaler/hh_contextual_family_tree/issues/19) | Familienseiten-Button: Variante B |
| CFT-20 | [#20](https://github.com/hartenthaler/hh_contextual_family_tree/issues/20) | Upstream-Vorschlag für einen Familienseiten-Hook |
| CFT-21 | [#21](https://github.com/hartenthaler/hh_contextual_family_tree/issues/21) | Konfigurierbare Ortsanzeige in Personen-Popups (umgesetzt) |
| CFT-22 | [#22](https://github.com/hartenthaler/hh_contextual_family_tree/issues/22) | Fokuskind (umgesetzt) |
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
Die Runtime und Renderer-Anbindung sind umgesetzt; reguläres Zeichnen ist nach #49/#50 aktiviert. Hardware-Abnahme: #51.
Die maschinenlesbare Übernahme mit Kriterien steht in [issues.json](issues.json).

Stand #37/#18 vom 8. Dezember: Runtime, Kompression, Worker-Anbindung und
Übersetzungen sind implementiert und mit getrennten lokalen Test-Ersatzmodulen
geprüft. #18 ist fertig; die restlichen Aufgaben aus #37 liegen seit 12. Dezember in #49 (Paketierung),
#50 (Runtime-/Sicherheitsabnahme) und #51 (schwache Hardware). Noch kein reguläres Diagramm auf einem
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
#20 bleibt für den möglichen Core-Hook in 2.3 offen. Die nächste Arbeit folgt dem folgenden Arbeitsplan.

## Arbeitsplan vom 11. Dezember 2026

| Plan-ID | Issue | Neues Arbeitspaket |
|---|---|---|
| CFT-40 | [#39](https://github.com/hartenthaler/hh_contextual_family_tree/issues/39) | Familienseiten-Button durch den Administrator abschaltbar |
| CFT-41 | [#40](https://github.com/hartenthaler/hh_contextual_family_tree/issues/40) | Bug: Jeder Wurzelwechsel startet Pyodide neu |
| CFT-42 | [#41](https://github.com/hartenthaler/hh_contextual_family_tree/issues/41) | Bug: „Bearbeiten“ öffnet den GEDCOM-Rohdaten-Editor |
| CFT-43 | [#42](https://github.com/hartenthaler/hh_contextual_family_tree/issues/42) | Analyse: SVG-Prüfliste an den Stand der Ersatzmodule binden |
| CFT-44 | [#43](https://github.com/hartenthaler/hh_contextual_family_tree/issues/43) | Private Kinder gemäß „Private Beziehungen anzeigen“ darstellen |
| CFT-45 | [#44](https://github.com/hartenthaler/hh_contextual_family_tree/issues/44) | Geschlecht X: vierter Wert aus CFT 0.9.3 |
| CFT-46 | [#45](https://github.com/hartenthaler/hh_contextual_family_tree/issues/45) | Upstream-Update auf CFT 0.9.3 (c1772e8) |
| CFT-47 | [#46](https://github.com/hartenthaler/hh_contextual_family_tree/issues/46) | Rufname wie in CFT 0.9.3; Stern-Markierung im Namen entfernen |
| CFT-48 | [#47](https://github.com/hartenthaler/hh_contextual_family_tree/issues/47) | Wurzelauswahl mit den Ehen beider Partner wie in CFT 0.9.2 |

Verbindliche Reihenfolge:

1. **Phase 1 abschließen:** #40 (Worker dauerhaft halten), #41 (Bearbeitungsziel),
   #45 (Upstream-Update auf CFT 0.9.3), #42 (SVG-Prüfung gegen 0.9.3),
   danach #50 (Runtime-/Sicherheitsabnahme) und #49 (GPL-Bindings paketieren/aktivieren).
   #37 ist abgeschlossen; #51 (echte schwache Hardware) übernimmt der Maintainer.
2. **Reader und Datenschutz:** #44 (Geschlecht X), #46 (Rufname), #47 (Wurzelauswahl
   beider Partner), dann #43 (private Kinder nach Baum-Einstellung) und #27 (Privacy Assistant).
3. **Einstellungen:** #39 (Admin-Seite und Familienseiten-Button), #24 (Admin-/Nutzeroptionen),
   #28 (Themes und Barrierearmut).
4. **Funktionen:** #22 (Fokuskind), #21 (konfigurierbare Ortsanzeige), #25 (Export/Browser-Druck),
   #26 (Personentab, setzt #40 voraus).

Die GPL-Freigabe von Doug liegt vor und ist geprüft. Bis #49/#50 abgeschlossen
sind, bleiben produktive Bindings deaktiviert; getrennte Testinstallationen sind weiterhin möglich.
#20 wartet auf Greg; bei Zustimmung hat der Core-PR Vorrang. #34 begleitet die
Abstimmung mit José und Doug; #35 bündelt die Dokumentation zum Ende von Phase 2.

E-9 legt weißen Diagrammhintergrund und die beiden Paletten CFT-Papierpalette
(Standard) und Modulfarben fest. José hat „other“ mit eigener Farbe und Legende
in CFT 0.9.3 umgesetzt. #44 übernimmt GEDCOM `SEX X` als PeopleMap-Wert `O`;
die Modulfarben erhalten eine vierte Farbe. Das Modul verwendet bis zur Umsetzung
weiterhin den bisherigen Renderer; die Planungsaktualisierung ist kein Upstream-Update.

## Umsetzung #40

Worker-Wiederverwendung und Fehlerbehandlung sind auf beiden Cores geprüft;
[Messwerte](reports/worker-reuse-2026-12-11.json). Danach folgt #41, anschließend #45 → #42 → #37.

## Umsetzung #41

Das Popover öffnet nur die reguläre Personenseite; dort gelten die
webtrees-Bearbeitungsrechte. Kein Rohdaten-Editor oder doppelter Aktionsbutton.
Rollenmatrix auf beiden Cores und Browser-Duplikatschutz sind geprüft;
[Bedienkonzept](interaction.md).
Als Nächstes #45, danach #42 und #37.

## Umsetzung #45

Original-Renderer 0.9.3 (`c1772e8`), Referenz-Pin und Legendentexte sind
aktualisiert. Preprocessing und Golden-Daten bleiben bis auf Commit-Metadaten
unverändert. [Nachweise](reports/upstream-093-2026-12-11.json).
Nächster Schritt #42, danach #37 bei
veröffentlichter Lizenz und abgeschlossener Sicherheitsprüfung. Im nächsten Block folgt die Reader-Kette
#44 → #46 → #47 vor #43/#27; sie kann während
weiterer Wartezeit auf Doug mit lokalen Test-Ersatzmodulen bearbeitet werden.

## Analyse #42

[SVG-Vertragsanalyse](svg-contract-analysis.md) liegt lokal vor. Die bestehende
Prüfung funktioniert für die untersuchten CFT-0.9.3-Optionen. Vorgeschlagen sind
enge Freigaben der drei bekannten Attribute, eindeutige ID-Bezüge vor DOM-
Einfügung und ein dauerhafter Vertragstest. Die anschließende lokale Umsetzung ist unten dokumentiert;
#42 bleibt bis zur Veröffentlichung offen. #37 bleibt eine separate
Lizenz-/Sicherheitsabnahme. Nächster Funktionsblock danach: #44 → #46 → #47.

## Umsetzung #42

SVG-Prüfung, gemeinsame ID-Behandlung und gepinnter Pyodide-Vertragstest sind
umgesetzt; Claudes Escaping-/Optionsfälle sind enthalten. Die CI führt den
Vertragstest aus. [Prüfergebnis](reports/svg-contract-2026-12-12.json).
Runtime-/Lizenz-/CSP-Abnahme bleibt separat #37;
danach bzw. während der Wartezeit folgt #44 → #46 → #47 vor #43/#27.

## Umsetzung #44

Der Reader liefert für sichtbares `SEX X` den CFT-Wert `O`, für unbekannte oder
nicht sichtbare Werte `U`. Partnerrollen bleiben HUSB/WIFE. X als Partner und
Kind ist in der Fixture und in den neu erzeugten Referenzdaten enthalten.
Die vier Legendenbegriffe kommen direkt aus dem Core (2.3 Enum, 2.2 SexXValue),
ohne eigene Geschlechtsübersetzungen. Tests auf beiden Cores und im
Original-Pyodide-Renderer sind ergänzt.
Die vierte Admin-Farbe bleibt Teil von #24. Als Nächstes #46, danach #47.

## Stand Phase 3: 14. Dezember 2026

Die offenen Konzeptgespräche aus #34 beginnen jetzt (#29/#30, #31, #32).
#28 ist umgesetzt und mit kleinen Theme-/Bedienprüfungen dokumentiert;
[Umfang und Grenzen](themes-accessibility.md). #33 und #51 tragen zusätzlich
`performance`; #57 verfolgt den gemeldeten konkreten Ladeabbruch ab vier Generationen.
Die Untersuchung dieses Fehlers und die Entscheidung in #55 bleiben separat.

## Aktualisierte Planung – 16. Dezember 2026

- #55: Josés Zustimmung liegt vor; nächstes stabiles CFT-Release abwarten. Dann veröffentlichte Schnittstelle prüfen, Pin/Referenzen aktualisieren und unsere Datenübergabe sowie Familienauswahl auf die gespeicherten Kinder-/Partnerschaftsreihenfolgen abstimmen. Bis dahin keine Anpassung. Popup-Ereignisse bleiben chronologisch; Datenschutz bleibt Voraussetzung.
- #64: Namenslängen später mit José diskutieren; offen, keine vorgezogene Änderung am Standard oder Renderer. Die Einstellung 20 hilft dem meldenden Nutzer. [Claudes Entwurf](64-name-length.md) beschreibt Automatik (0 → vorläufig 30/12/9 nach Generationenzahl), Schnelleinstellung ohne Datenneuladen, Erhalt gespeicherter Werte sowie noch ausstehende visuelle Vergleiche. Werte und Standard sind noch nicht beschlossen.
- CFT-Grundkonzept/Renderer im Original, webtrees-Integration in unserem Repository behandeln; übergreifende Themen verlinken.
- CMM-Korrektur laut Maintainer erledigt; keine weitere CMM-Aufgabe. #58 (Legendenexport bereits unterstützt) und #62 (Startkorrektur erfolgreich bestätigt) abgeschlossen.
- #57 ist behoben; allgemeine Performance-Arbeiten bleiben #33 und #51. Die übrigen Phase-3-Themen und #60 (Ortshierarchien) sind davon unabhängig.
