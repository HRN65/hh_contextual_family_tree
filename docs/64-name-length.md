# Namenslänge: Entwurf für Automatik und Schnelleinstellung

Bezug: [#64](https://github.com/hartenthaler/hh_contextual_family_tree/issues/64),
CFT 0.9.3 @ `c1772e8`.

## Status

**Aktualisierung zur Übernahme von CFT 1.0.0:** Der unten dokumentierte Vorschlag
für `0 = automatisch` entfällt. Das Modul übernimmt den Upstream-Standard 25
für ungesetzte Wortlängen und `box_width_factor` (0,5–3,0; Standard 1,0).
Explizit gespeicherte Werte bleiben erhalten. Eine mögliche Schnelleinstellung
für beide Optionen ist nach der Integration neu zu bewerten, noch nicht beschlossen.
#64 ist inzwischen auf Wunsch des Maintainers geschlossen: CFT 1.0.0 löst das
gemeldete Problem vorerst ausreichend. Die früheren Offenlassen-Vermerke unten
dokumentieren den damaligen Stand.
[Umsetzung und Abnahme](upstream-100.md).

## Historischer Entwurf zu CFT 0.9.3

Claudes Übergabe, vom Maintainer am 16. Dezember 2026 bereitgestellt.
Dies ist ein Vorschlag, keine beschlossene Änderung. José möchte das Thema
später diskutieren; #64 bleibt offen. Standard, gespeicherte Einstellungen,
Datenübergabe und Renderer bleiben vorerst unverändert. Flexible Kartenbreiten
und die grundlegende Kürzungslogik sind mit dem Original-CFT abzustimmen;
Einstellungsverwaltung und Bedienung gehören in das webtrees-Modul.

## Befund laut Übergabe

- `name_length` (Standard 7, Bereich 4–30) wird unverändert an den Renderer übergeben.
- `shorten_name_unit()` kürzt jedes längere Namenswort auf vier Buchstaben und einen Punkt.
- Ab der dritten Generation geschieht dies in `display_name()` unabhängig von der
  verfügbaren Breite. In Generation 0 und 1 prüft `extended_name()` die Breite mit `fits`.
- `prepare_text()` schneidet verbleibenden Überlauf mit Pango und `EllipsizeMode.END` ab.
- Die Kartenbreite hängt von der Generationenzahl ab; Änderungen daran sind eine Upstream-Aufgabe.

## Vorgeschlagene Aufgaben

### 1. Wert „automatisch“ für `name_length`

- [ ] Neben 4–30 den Wert `0` = automatisch anbieten und als ungesetzten Admin-Standard verwenden.
- [ ] Ausdrücklich gespeicherte Werte von Administratoren und Nutzern unverändert erhalten.
- [ ] Automatik im Modul vor der Renderer-Ausführung auflösen; der Renderer erhält nur 4–30.
- [ ] Folgende Startwerte anhand der visuellen Vergleiche prüfen und erst danach festlegen:

| Angezeigte Generationen | Vorgeschlagenes `name_length` |
|---|---|
| bis 4 | 30 |
| 5 | 12 |
| ab 6 | 9 |

Auch 30 ist eine Wortlängengrenze, keine vollständige Abschaltung der
Wortkürzung. Längere Namenswörter können weiterhin mit Punkt gekürzt werden;
Breitenüberlauf kann zusätzlich „…“ erzeugen. Die Hilfe darf volle Namen nur
versprechen, soweit Wortlänge und verfügbare Breite dies zulassen.

### 2. Schnelleinstellung am Diagramm

- [ ] Neben der Generationenwahl in `chart-page.phtml` „Namen“ anbieten:
  automatisch / kurz (7) / mittel (12) / lang (30).
- [ ] Bei angemeldeten Nutzern die Wahl in den persönlichen Einstellungen speichern;
  bei Gästen nur für diesen Aufruf als URL-Parameter verwenden.
- [ ] Mit den bereits geladenen Daten neu rendern; keinen neuen Datenrequest auslösen.
- [ ] Bestehende individuelle Werte außerhalb der drei Schnellauswahlen erhalten und
  eindeutig darstellen, statt sie beim Öffnen still auf einen Preset-Wert zu setzen.

### 3. Visueller Vergleich vor der Festlegung

- [ ] SVG-Exporte vorher/nachher für 2, 3, 4, 5 und 6 Generationen erstellen:
  `komplex.ged` sowie ein großer Baum mit langen Namen, Doppelnamen,
  Adelsprädikaten und Zusätzen wie „von“ und „zu“.
- [ ] Prüfen, ob „…“ in dichten Diagrammen schlechter unterscheidbar ist als die Punktkürzung.
- [ ] Erst danach Automatikwerte festlegen; geeignete Vergleichsbilder im Issue hinterlegen.

Diese Vergleiche sind künftige Abnahmeaufgaben; sie wurden noch nicht durchgeführt.

### 4. Hilfe und Texte

- [ ] Die Einstellung „Maximale Länge eines Namensworts“ nennen.
- [ ] Automatik, Punktkürzung, „…“ und den Zusammenhang mit „Chart font size factor“ erklären.
- [ ] Bei Umsetzung README-Einstellungen und CHANGELOG ergänzen.
- [ ] Neue Texte in POT und PO aufnehmen und Übersetzungen ohne fuzzy-Einträge kompilieren.

## Vorgeschlagene Abnahme

- [ ] Bis zu vier Generationen zeigt die Automatik Namen weitgehend vollständig,
  soweit Wortlängengrenze und Breite dies zulassen.
- [ ] Bestehende gespeicherte Werte bleiben unverändert.
- [ ] Automatik reagiert auf einen Generationenwechsel; der Renderer erhält nie `0`.
- [ ] Schnelleinstellung, Persistenz und Gästeparameter funktionieren; reine Namenswechsel
  verwenden die bereits geladenen Daten.
- [ ] Gezielte Prüfungen unter webtrees 2.2 und 2.3.0-dev sowie gültige Übersetzungskataloge.
