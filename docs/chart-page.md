# Diagrammseite und Einstieg (#11)

Stand: 8. Dezember 2026. Das Modul bietet jetzt Einträge im Diagramm-Menü und
im Menü einer Personenbox sowie die HTML-Route `/tree/{tree}/cft/{xref}`.
Core-Autovervollständigung, Vorfahrengenerationen 1–6 oberhalb der zusätzlich
gezeigten Wurzelfamilie und die Partnerauswahl verwenden
die zugriffsgeprüfte Wurzelauswahl. Heiratsjahre sortieren die Partnerliste;
undatierte Einträge folgen zuletzt.

Person, gewählte Familie und Generationen stehen in der kanonischen URL.
Formulare verwenden POST/Redirect/GET; mit verfügbarem Renderer lädt die
Navigation die kanonische Antwort innerhalb derselben Seite. Ein Personenwechsel verwirft die zuvor
gewählte Familie. Herkunftsfamilie/Fokuskind und fehlende Wurzel erhalten eigene
Hinweise. Bei fehlender Wurzel führt ein Link zur Personenseite.

Die Werkzeugleiste folgt dem vereinbarten Bedienkonzept: Zoom −/+, Einpassen,
Vollbild, Legende, Export und Einstellungen. Zoom, Einpassen und Vollbild
werden nach erfolgreichem Rendering aktiviert; Legende, Export und Einstellungen
bleiben bis zu ihren Arbeitspaketen deaktiviert. Die Seite erklärt ausdrücklich,
dass das Diagramm noch nicht verfügbar ist; die neue Laufzeit-Anbindung enthält getrennte Lade-/Fehlerzustände.
Die reguläre Auslieferung bleibt ohne Diagramm, solange die Ersatzmodule fehlen.
Der vollständige lokale Test verwendet ausschließlich synthetische Daten und
separat installierte Test-Ersatzmodule ([Details](runtime-integration.md)).

Die Seite serialisiert keine PeopleMap und legt keinen JSON-Endpunkt an.
#10 liefert die Daten jetzt getrennt; #9 und #12–#14 sind nach E-7 entfallen. Authentifizierung,
Baum-/Modulzugriff, sichtbare Wurzel, sichere Namensausgabe und Core-CSRF-Prüfung
bleiben aktiv. Die Suchvorschläge kommen vom unveränderten Core-Endpunkt;
ausgewählte Namen werden auf der Seite durch die eigene VisibilityPolicy geprüft.

Die Registrierung berücksichtigt Aura-Routing in 2.2 und RouteCollection in
2.3. Beide Versionen wurden mit der echten Core-PHPUnit-Suite und PHPStan Level 8
geprüft. `tests/browser/chart-page.cjs` prüfte zusätzlich in laufenden isolierten
Installationen mit Edge: echte Namenssuche, Personen-/Partnerwechsel,
Generationen, kanonische URLs, Hinweiszeilen und Werkzeugleiste.
Screenshots liegen lokal unter `build/screenshots/chart-page-18832.png` und
`chart-page-18833.png`. Die ursprüngliche #11-Abnahme umfasste 37 Core-Tests mit
225 Assertions je Core; der aktuelle Umfang steht im [Testkonzept](testing.md).

Die Anwendungstexte werden aus Produktklassen **und** den PHTML-Views extrahiert.
Das JavaScript-Bundle enthält die aktive Runtime-, Interaktions- und
Navigationsanbindung; ESLint und esbuild werden in der CI geprüft.

## Interaktion und Ansichtssteuerung

#38 und anschließend #15 sind implementiert: zugriffsgeprüfte
Personen-/Kind-Detailfenster, Partnerwahl und Wurzelwechsel, Zoom/Pan,
Touch-Pinch, Einpassen, Vollbild und URL/History. Das Original-SVG bleibt
unverändert; Bedienelemente liegen in einer separaten Ebene. Einzelheiten und
Prüfumfang stehen in [Interaktion](interaction.md). Die reguläre
Renderer-Freigabe bleibt von #36/#37 abhängig.
