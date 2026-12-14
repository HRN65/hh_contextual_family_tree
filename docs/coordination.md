# Abstimmung mit José Luís Borges und Doug Blank

Stand: 13. Dezember 2026.

José unterstützt die webtrees-Portierung und den weiteren Austausch. Adoption und
Pflege sind als Erweiterungsthemen für Phase 3 abgestimmt, noch nicht als konkrete
Darstellung entschieden. Zeitachse und Annotationen werden ebenfalls weiter
abgestimmt. Urheberschaft, Original und Paper bleiben deutlich genannt.

CFT 0.9.3 (`c1772e83b9c87a153642bf16578404f9af9fcf07`) ist unverändert eingebunden.
Geschlecht Other/Unknown (#44), Rufnamen (#46) und die Familienauswahl über beide
Partner (#47) sind im Modul übernommen. Der Fork bleibt für mögliche Beiträge
zum Original erhalten; daraus folgt keine bereits versandte Upstream-Änderung.

## Dougs freigegebene Browser-Bindings

Doug hat `scripts/pyodide-stubs/` in Gramps Connect unter GPL-3.0-or-later
veröffentlicht ([PR #176](https://github.com/dsblank/gramps-connect/pull/176)).
Der geprüfte Pin lautet `8a6d010a46b314e69bd339dc548243e654f37462`.
Das Modul übernimmt unverändert die drei geprüften Cairo/Pango-Dateien, die
Lizenz und Herkunftshinweise. Die OffscreenCanvas-Textmessung liegt im Cairo-
Stand-in selbst; es gibt keine Abhängigkeit von der AGPL-Anwendung.
Die übrigen Teile von Gramps Connect bleiben AGPL. Dies ist keine Freigabe des
gesamten Projekts und keine Doppellizenz aller Beiträge.

Die Paketierung und Aktivierung (#49), SVG-Vertragsprüfung (#42) und Runtime-/
CSP-Abnahme (#50) sind umgesetzt. Hermann hat die reguläre Fassung auf seinem
Server erfolgreich getestet. E-7 bleibt ausschließlich Variante P (Pyodide).
Die separate Messung auf echter schwacher Hardware bleibt unabhängig in #51;
#36 ist mit Verweis darauf abgeschlossen. Nach Maintainer-Entscheidung blockiert
die Messung weder Phase 2 noch weitere Freigaben. Der Servertest ist kein Hardware-Benchmark.

Dougs Sicherheitsänderung `738af1a` betrifft die Gramps-Connect-Oberfläche,
nicht diese drei Stand-ins. Unsere eigene enge SVG-Allow-List bleibt maßgeblich;
Bilder und externe Verweise sind weiterhin ausgeschlossen.

## Noch offen

#34 begleitet die weitere Abstimmung. #29–#32 erfordern eigene Entwurfsentscheidungen,
#33 behandelt große Bäume. Für einen Familienkontext im Core-Diagrammmenü ist
[webtrees #5584](https://github.com/fisharebest/webtrees/issues/5584) offen.
Gregs Antwort steht aus (#20); der funktionierende 2.2-Einstieg bleibt bestehen.

## CustomModuleManager

Die Aufnahme des Moduls in den Modulkatalog ist mit
[Jefferson49/CustomModuleManager PR #92](https://github.com/Jefferson49/CustomModuleManager/pull/92)
beantragt. Der Eintrag in `src/Configuration/custom_module_list.json` verwendet
Release `v2.2.6.0`, Kategorie `charts`, den internen Namen
`_hh_contextual_family_tree_` und den GitHub-Update-Service mit Tag-Präfix `v`.
Er ergänzt nur dieses Modul; der PR ist offen und noch nicht zusammengeführt.

Das wiederverwendbare Verfahren für neue Module ist im
[Modul-Template](https://github.com/hartenthaler/hh-webtrees-module-template/blob/main/docs/MODULE-MANAGER.md)
dokumentiert. Eine `composer.json` allein ersetzt die Aufnahme in diesen Katalog nicht.

## Beginn der konzeptionellen Phase 3

Mit dem ersten öffentlichen Release beginnen ab 14. Dezember 2026 die offenen
konzeptionellen Diskussionen mit José und Doug: Adoptiv-/Pflegeansichten (#29/#30),
Zeitachse (#31) und Annotationen (#32). Bedeutung, Darstellung und Schnittstellen
werden zuerst abgestimmt; es gibt noch keine pauschale Umsetzungszusage.
#55 wartet weiterhin auf José. Performance ist als `performance` in #33 und #51
markiert; der konkrete Ladefehler ab vier Generationen steht getrennt in #57.
#28 betrifft die unabhängige webtrees-Theme-/Bedienintegration.

## Initiative zur Darstellung sozialer und rechtlicher Familien – 14. Dezember 2026

Hermann kündigt eine Nachricht an José Luís Borges an, um die Darstellung
sozialer und rechtlicher Familien in CFT grundsätzlich abzustimmen. Grundlage
ist der neu gefasste Vorschlag in #29: Adoptiv-, Pflege- und Radafamilien,
elternspezifische Verknüpfungen sowie die Abgrenzung von Sealing und
biologischer Abstammung.

Bevorzugt wird eine native, abwärtskompatible Erweiterung im Original-CFT,
die das webtrees-Modul anschließend unverändert über den Upstream-Pin übernimmt.
Die Vorschläge zur Kinderreihe und zur umschaltbaren Abstammungsansicht sind
Gesprächsgrundlage; Darstellung, Semantik und Schnittstelle sind noch nicht
mit José vereinbart. Den Kontakt zu José übernimmt Hermann selbst.

Für die Abstimmung liegen zwei vollständige GEDCOM-Dateien im Repository bereit:

- `tests/fixtures/komplex.ged`: unveränderte Ausgangsdatei von Hermann Hartenthaler.
- `tests/fixtures/komplex-erweitert.ged`: Ausgangsdatensätze plus einseitige Adoption,
  Pflege/Birth in derselben Familie, Rada, Sealing, `_FREL`/`_MREL`, ein geschütztes
  Adoptionsereignis sowie Statusfälle für #61; insgesamt 47 Personen und 18 Familien.

Herkunft, Fallzuordnung und Einschränkungen stehen in `tests/fixtures/README.md`.
Die Dateien sind vorbereitet; Versand der Nachricht und Antwort von José sind
noch nicht bestätigt. Nach Rückmeldung werden der vereinbarte Umfang und die
Entscheidung E-10 in #29 und der lokalen Anforderungsdokumentation festgehalten.
