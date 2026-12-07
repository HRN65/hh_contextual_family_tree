# Diagrammseite und Einstieg (#11)

Stand: 7. Dezember 2026. Das Modul bietet jetzt Einträge im Diagramm-Menü und
im Menü einer Personenbox sowie die HTML-Route `/tree/{tree}/cft/{xref}`.
Core-Autovervollständigung, Generationen 1–6 und die Partnerauswahl verwenden
die zugriffsgeprüfte Wurzelauswahl. Heiratsjahre sortieren die Partnerliste;
undatierte Einträge folgen zuletzt.

Person, gewählte Familie und Generationen stehen in der kanonischen URL.
Formulare verwenden POST/Redirect/GET; ein Personenwechsel verwirft die zuvor
gewählte Familie. Herkunftsfamilie/Fokuskind und fehlende Wurzel erhalten eigene
Hinweise. Bei fehlender Wurzel führt ein Link zur Personenseite.

Die Werkzeugleiste folgt dem vereinbarten Bedienkonzept: Zoom −/+, Einpassen,
Vollbild, Legende, Export und Einstellungen. Ihre Schaltflächen bleiben bis zur
Umsetzung der jeweiligen Pakete deaktiviert. Die Seite erklärt ausdrücklich,
dass das Diagramm noch nicht verfügbar ist; der Navigationsindikator behauptet
keinen bereits vorhandenen Datenabruf oder Renderer.

Die Seite serialisiert keine PeopleMap und legt keinen JSON-Endpunkt an.
#9, #10 und #12–#14 wurden dafür nicht begonnen. Authentifizierung,
Baum-/Modulzugriff, sichtbare Wurzel, sichere Namensausgabe und Core-CSRF-Prüfung
bleiben aktiv. Die Suchvorschläge kommen vom unveränderten Core-Endpunkt;
ausgewählte Namen werden auf der Seite durch die eigene VisibilityPolicy geprüft.

Die Registrierung berücksichtigt Aura-Routing in 2.2 und RouteCollection in
2.3. Beide Versionen wurden mit der echten Core-PHPUnit-Suite und PHPStan Level 8
geprüft. `tests/browser/chart-page.cjs` prüfte zusätzlich in laufenden isolierten
Installationen mit Edge: echte Namenssuche, Personen-/Partnerwechsel,
Generationen, kanonische URLs, Hinweiszeilen und Werkzeugleiste.
Screenshots liegen lokal unter `build/screenshots/chart-page-18832.png` und
`chart-page-18833.png`. Der lokale Gesamtstand umfasst 37 Core-Tests mit
225 Assertions je Core.

Die Anwendungstexte werden aus Produktklassen **und** den PHTML-Views extrahiert.
Die kleine JavaScript-Datei dient ausschließlich der Seitennavigation;
ESLint prüft sie unabhängig vom weiterhin deaktivierten Renderer-Build.
