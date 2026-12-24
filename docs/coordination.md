# Abstimmung mit José Luís Borges und Doug Blank

Stand: 17. Dezember 2026.

José unterstützt die webtrees-Portierung und den weiteren Austausch. Adoption und
Pflege sind als Erweiterungsthemen für Phase 3 abgestimmt, noch nicht als konkrete
Darstellung entschieden. Zeitachse und Annotationen werden ebenfalls weiter
abgestimmt. Urheberschaft, Original und Paper bleiben deutlich genannt.

CFT 1.0.0 (`874dbbf513e51b382c01f23f9340b36065e62b79`) ist unverändert eingebunden.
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

Die Aufnahme wurde mit [Jefferson49/CustomModuleManager PR #92](https://github.com/Jefferson49/CustomModuleManager/pull/92) angestoßen; dieser PR ist inzwischen geschlossen, nicht gemergt. Laut Maintainer ist die CMM-Korrektur erledigt. Unser Metadatenschlüssel lautet seit `872122c` `tag_prefix` mit dem Wert `v`. Es gibt dazu keine weitere offene Aufgabe.

Das wiederverwendbare Verfahren für neue Module ist im
[Modul-Template](https://github.com/hartenthaler/hh-webtrees-module-template/blob/main/docs/MODULE-MANAGER.md)
dokumentiert. Eine `composer.json` allein ersetzt die Aufnahme in diesen Katalog nicht.

## Beginn der konzeptionellen Phase 3

Mit dem ersten öffentlichen Release beginnen ab 14. Dezember 2026 die offenen
konzeptionellen Diskussionen mit José und Doug: Adoptiv-/Pflegeansichten (#29/#30),
Zeitachse (#31) und Annotationen (#32). Bedeutung, Darstellung und Schnittstellen
werden zuerst abgestimmt; es gibt noch keine pauschale Umsetzungszusage.
#55 ist mit der Übernahme von CFT 1.0.0 umgesetzt und gezielt nachgewiesen. Performance ist als `performance` in #33 und #51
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
  Adoptionsereignis, Statusfälle für #61 sowie Abstammung von zwei Halbgeschwistern
  für #72; insgesamt 59 Personen und 24 Familien.

Herkunft, Fallzuordnung und Einschränkungen stehen in `tests/fixtures/README.md`.
Die Dateien sind vorbereitet; Versand der Nachricht und Antwort von José sind
noch nicht bestätigt. Nach Rückmeldung werden der vereinbarte Umfang und die
Entscheidung E-10 in #29 und der lokalen Anforderungsdokumentation festgehalten.

## Reihenfolge, Namenslängen und Zuständigkeit – 16. Dezember 2026

José bestätigt im [Original-Issue #1](https://github.com/jlmborges/ContextualFamilyTrees/issues/1), dass die gespeicherte Partnerschaftsreihenfolge bereits in der Entwicklungsversion erhalten bleibt. Dieselbe Regel soll für Kinder gelten. Laut Rückmeldung des Maintainers kommt dies mit dem nächsten stabilen Release. #55 wartet damit auf die Veröffentlichung, nicht auf eine grundsätzliche Entscheidung. Datenübergabe und gepinnter CFT-Code bleiben bis dahin unverändert. Danach veröffentlichte Schnittstelle prüfen, Pin/Referenzen aktualisieren, CHIL-/FAMS-Reihenfolgen und Familienauswahl abgleichen; nur wenige gezielte Regressionstests. Popup-Ereignisse bleiben chronologisch.

Zu #64 möchte José die Diskussion später führen. Der Issue bleibt offen; Standard und Renderer werden vorerst nicht geändert. Die persönliche Einstellung „Maximum name length in chart boxes“ = 20 hilft dem meldenden Nutzer bereits. Claudes inzwischen bereitgestellte Übergabe ist als [Entwurf zu Automatik und Schnelleinstellung](64-name-length.md) dokumentiert. Die Startwerte 30/12/9 und der neue Standard sind Vorschläge, keine Festlegung; visuelle Vergleiche und Abstimmung stehen aus.

Künftige Themen werden nach Schwerpunkt im Original-CFT-Repository oder im webtrees-Modul behandelt: gemeinsames Design und Renderer im Original, webtrees-Datenübergabe, Datenschutz und Bedienintegration hier. Übergreifende Aufgaben werden gegenseitig verlinkt; kein paralleler Renderer-Fork.

#58 ist als bereits unterstützter Legendenexport geschlossen. Der Nutzer ro-la und der Maintainer bestätigen die Behebung von #62 nach dem Update; dieser Issue ist ebenfalls geschlossen.

## CFT 1.0.0 – 17. Dezember 2026

Das angekündigte Release liegt vor und ist bytegleich eingebunden (#55).
Explizite CHIL-/FAMS-Listen, Wurzelfamilie und aktive Partnerpriorität sind im
Adapter umgesetzt; Reihenfolgen und Familienmarken sind mit synthetischen Fällen
und `komplex.ged` geprüft. Popup-Ereignisse bleiben chronologisch.

#64: Upstream-Standard 25 für ungesetzte Namenslängen, Kartenbreitenfaktor und
neue Rückkehrpfeil-Offsets übernommen. Gespeicherte Werte bleiben erhalten.
Der Automatik-Entwurf entfällt; eine Schnelleinstellung wird später neu bewertet.
Die Grundsatzfrage zur Kürzung bleibt auf Josés Wunsch offen.

Die soziale/rechtliche Erweiterung aus [Original-Issue #2](https://github.com/jlmborges/ContextualFamilyTrees/issues/2)
ist hiervon unabhängig: `parent_links` und E-10 sind weiterhin nicht vereinbart.
Aktuelle Abnahme: [CFT 1.0.0](upstream-100.md). Frühere datierte Wartestände sind historisch.

## Aktueller Abstimmungsstand vor der nächsten Serverabnahme

- #64 ist auf Wunsch des Maintainers geschlossen. Die Verbesserungen aus CFT
  1.0.0 (Standard 25, Kartenbreitenfaktor) lösen das gemeldete Problem vorerst
  ausreichend; die früheren Offenlassen-Vermerke sind überholt.
- Die Zeitachsen-Diskussion steht im [Original-Issue #3](https://github.com/jlmborges/ContextualFamilyTrees/issues/3).
  José Borges ist wegen der Lesbarkeit noch nicht überzeugt. Das Modul erprobt die
  Achse deshalb als abschaltbare Option (#31): Der Adapter gibt jeder Generation
  einen gemeinsamen Zeitursprung, die CFT-Originaldateien bleiben unverändert.
- Der Verlust der Bedeutung von Datumsbereichen ist als Bug im
  [Original-Issue #4](https://github.com/jlmborges/ContextualFamilyTrees/issues/4)
  gemeldet. Beide Grenzen sollen erhalten bleiben, etwa als `[1800,1810]`;
  interne Layoutkoordinaten dürfen nicht die angezeigte Datumsangabe ersetzen.
  Die aktuelle Erläuterung in Legende/Export beschreibt den vorhandenen Fehler,
  nicht dessen Behebung. Der gepinnte Original-Code bleibt unverändert.
- #32 ist im webtrees-Modul umgesetzt: Anmerkungen nutzt der unveränderte Renderer;
  die Bedienung und Klartext-Eingabe liegen im Diagramm-Dialog. Eine Markdown-
  Integration wurde nach Rückfrage ausdrücklich nicht gewählt.
- #60 bleibt für die Orts-Serverabnahme offen. PLAC wird laut Maintainer korrekt
  ausgegeben. Quellenhinweise sind geklammert, Gültigkeitsdaten lokalisiert,
  GOV-Ausgangsobjekte dürfen auch Friedhöfe/Gebäude sein. Der aktuelle Wangen-Abbruch wurde inzwischen über die öffentlichen GOV-Daten
  auf den ausgeschlossenen Typ 46 (Regierungsbezirk) eingegrenzt und lokal korrigiert;
  erneute Serverabnahme steht aus.
  Die gewünschte Umbenennung „historisch“ zu „heutig“ wurde vom Maintainer als
  Denkfehler zurückgenommen; kein heutiger Ersatz bei offenen Ereignisdaten.

## Abschluss für Release 2.2.6.4 — 18. Dezember 2026

Der Maintainer hat den Abschluss von #32 und #60 angeordnet. Beide Themen sind
im Release enthalten; frühere Offen-/Nachtestvermerke oben sind historische
Zwischenstände. Ortsnamenvarianten teilen eine Hierarchie und verwenden die
vereinbarte Sprach-/Datumspriorität. Anmerkungen bleiben Klartext und nur in
der geöffneten Ansicht. Die Original-CFT-Datumsbereichsfrage (#4) bleibt offen.
