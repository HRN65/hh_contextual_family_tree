# SVG-Vertrag: Analyse zu #42

Analyse vom 11. Dezember 2026. Die damalige Ausgangslage und der Vorschlag
stehen unten; die anschließende Umsetzung vom 12. Dezember ist am Ende dokumentiert.

## Quellen und Versionsbindung

- CFT 0.9.3: `c1772e83b9c87a153642bf16578404f9af9fcf07`.
- Lokale Test-Ersatzmodule: Gramps Connect `d78435630b0d255d2c4e299cfd26dbd2a900b479`.
- Neu geprüfter Gramps-Connect-HEAD: `5fc48c7013d8cd39fd3c96b5265d051890498fd9`,
  Commit-Zeit 11. Dezember 2026, 18:45 UTC.
- `cairo/__init__.py`, `Pango.py` und `PangoCairo.py` sind an diesen beiden
  Gramps-Connect-Ständen **bytegleich**. Die drei im Issue genannten Attribute
  waren deshalb bereits im Test-Pin vorhanden. Dies ist keine Aussage über
  andere Dateien, Lizenzfreigabe oder die gesamte Sicherheitsrunde (#37).

[Prüfsummen, Profile und Ergebnisse](reports/svg-contract-analysis-2026-12-11.json).

## Gesamtes Ausgabevokabular der Ersatzmodule

`Surface.to_svg()` und die Zeichenmethoden in `cairo/__init__.py` erzeugen:

| Bereich | Elemente | Attribute / Inhalte |
|---|---|---|
| Wurzel | `svg` | `xmlns`, `width`, `height`, `viewBox`, fester Größen-`style`, `data-gramplet-drawing` |
| Fläche und Kontur | `path`, `rect` | `d`, `x`, `y`, `width`, `height`, `fill`, `fill-opacity`, `fill-rule`, `stroke`, `stroke-width`, `stroke-opacity`, `stroke-linecap`, `stroke-linejoin`, `stroke-miterlimit`, `stroke-dasharray`, `stroke-dashoffset` |
| Beschneidung | `clipPath`, `path`, `g` | `id`, `d`, `clip-rule`, `clip-path="url(#…)"` |
| Schrift | `text`, `tspan` | `transform`, `font-family`, `font-size`, `font-weight`, `font-style`, `fill`, `fill-opacity`, `xml:space`, `text-decoration`, `x`, `y` |
| Cairo-Link-Tags | `a`, `title` | `href`, Titeltext; für CFT nicht erforderlich und weiterhin abzuweisen |

Pango berechnet Layout und Schriftparameter; PangoCairo reicht das Ergebnis an
`draw_text_run()` weiter. Die XML-Erzeugung liegt im Cairo-Ersatz. Namen,
Annotationen und sonstige Textläufe werden dort XML-escaped; CFT verwendet
`set_text()`, nicht die Pango-Markup-Funktion.

## Was CFT tatsächlich erreicht

Der Renderer setzt keinen Even-odd-Füllmodus, ruft weder Cairo-Link-Tags noch
Pango-Markup/Unterstreichung auf. Die Optionen ändern diese API-Auswahl nicht.
Daraus folgt für den aktuellen CFT-Stand:

| Ausgabe des Ersatzes | Erzeugbar durch Ersatz | Von CFT 0.9.3 angefordert | Prüfung im Analysestand | Vorschlag |
|---|---|---|---|---|
| `fill-rule` | Bei Even-odd-Fläche | Nein | Abgewiesen | Gezielt mit Enum-Werten erlauben |
| `clip-rule` | Bei Even-odd-Clip | Nein | Abgewiesen | Gezielt mit Enum-Werten erlauben |
| `text-decoration` | Bei Unterstreichung | Nein | Abgewiesen | Gezielt für Text erlauben |
| `a` / `href` / `title` aus Link-Tags | Ja | Nein | Abgewiesen | Weiter abweisen; Interaktion bleibt in der geprüften UI-Ebene |

242 Diagramm-/Legendenpaare mit 60 Optionsprofilen wurden erzeugt: beide
Referenzeingaben mit zwei/sechs Generationen, jede numerische Unter-/Obergrenze,
alle booleschen Werte, ausgewählte kombinierte Grenzwerte, Annotation mit
Sonderzeichen sowie beide Farbschemata; zusätzlich zwei dichte Sechs-Generationen-
Fälle. **Alle wurden von der unveränderten Browser-Prüfung akzeptiert.**
Dabei erschienen `svg`, `rect`, `path`, `clipPath`, `g`, `text`, `tspan`.
Die übrigen, schon erlaubten Formen wie `circle`, `line` und `defs` wurden nicht
benötigt. Zusätzliche direkte Proben des unveränderten Ersatzes erzeugen die
drei fehlenden Attribute sowie Cairo-Link-Tags; diese Proben werden erwartungsgemäß
abgewiesen. Die beiden Farbkonfigurationen wurden durch kontrollierte
Test-Konfigurationsdaten bedient; damit ist #24 nicht implementiert.

Die Matrix lief mit den originalen Ersatzdateien unter nativem Python und deren
Schriftmessungs-Rückfall, anschließend mit der echten DOM-/SVG-Prüfung in Edge.
Sie ergänzt die echten Pyodide-Tests aus #45, ersetzt diese aber nicht.
Die Kombination aller Optionen ist nicht vollständig kartesisch untersucht.
Die statische API-Durchsicht begründet, weshalb die fehlenden Attribute auch
bei anderen gültigen Optionskombinationen nicht angefordert werden.

## Verhalten bei unbekannter Ausgabe

Empfehlung: **Unbekannte Elemente oder Attribute weiterhin zurückweisen.**
Eine automatische Entfernung vermeintlich harmloser Angaben kann insbesondere
Beschneidung, Füllregel, Textposition oder die Bedeutung der Grafik verändern.
Bei einem gepinnten Produzenten soll eine neue Ausgabe eine bewusste Prüfung
auslösen. Bekannte zusätzliche Präsentationsattribute werden ausdrücklich mit
Element- und Wertebereich beschrieben:

- `fill-rule`: `nonzero` oder `evenodd`, nur an Flächenpfaden.
- `clip-rule`: `nonzero` oder `evenodd`, nur an Pfaden einer `clipPath`-Definition.
- `text-decoration`: `underline`, nur an Text/Textläufen (die Umsetzung beschränkt
  sich auf den tatsächlich vom Ersatz erzeugten Wert).

Keine allgemeine CSS-Freigabe. Skripte, Ereignisattribute, externe Ressourcen,
Fremdelemente und SVG-Links bleiben ausgeschlossen. Attribut-Namensräume sollten
zusätzlich exakt geprüft werden: normale Attribute ohne Namensraum,
`xml:space` ausschließlich im XML-Namensraum, die SVG-Namensraumdeklaration
explizit. Die damalige Prüfung verwendete für die meisten Attribute nur
`localName`. Lokale Clip-Bezüge sollten im selben SVG auf genau eine passende
`clipPath`-Definition zeigen; doppelte und nicht auflösbare Kennungen abweisen.

## ID-Kollisionen

Der Cairo-Ersatz bildet IDs als `c<id(surface) % 100000>_<Zähler>`. Der Zähler
verhindert Wiederholung innerhalb einer Surface, der gekürzte Objektwert jedoch
keine Wiederholung zwischen Surfaces. Im kontrollierten Versuch entstand nach
85 gleichzeitig aufbewahrten Surfaces natürlich eine Kollision, ohne Änderung
an `id()` oder den Ersatzdateien. Dies ist ein Existenznachweis, keine
Wahrscheinlichkeitsmessung für zwei Surfaces im Produkt.

Zwei daraus erzeugte SVGs bestehen die aktuelle Prüfung einzeln. Im selben
HTML-Dokument wird der zweite Clip-Bezug in Edge dem ersten Element zugeordnet;
die blaue horizontale Fläche erscheint dadurch vertikal. Die Exportfunktion
verhindert dies bereits durch `plot-`-/`legend-`-Präfixe.
[Browser-Nachweis](images/cft-svg-id-collision.png).

**Aktuelle Einordnung:** CFTs Legende erzeugt in allen untersuchten Profilen
keine IDs und keine Clip-Bezüge. Zwischen dem heutigen Diagramm und der Legende
wurde deshalb kein Konflikt festgestellt. Es bleibt ein unvollständiger
Vertrag für weitere SVGs auf derselben Seite und spätere Rendereränderungen.

Empfehlung: Jede validierte Grafik vor DOM-Einfügung mit einem eigenen,
instanzbezogenen Präfix versehen; sämtliche erlaubten lokalen Bezüge gemeinsam
umschreiben. Diagramm, Legende und weitere Modulinstanzen getrennt behandeln.
Eine gemeinsame Hilfsfunktion für Bildschirm und Export vermeidet zwei
abweichende Implementierungen. Keine Änderung der originalen Python-Geometrie.

## Vorgesehene Umsetzung und dauerhafte Tests

1. Den Ausgabe-Vertrag an CFT-Commit, Ersatzmodul-Commit und alle drei
   Dateiprüfsummen binden; den heutigen Hashvergleich als Ausgangslage festhalten.
2. Die drei bekannten Präsentationsattribute mit Element-/Enum-Prüfung ergänzen.
   Namensräume und lokale Clip-Bezüge prüfen; sonst strikt abweisen.
3. IDs nach erfolgreicher Prüfung pro Grafik/Instanz umschreiben und die
   bestehende Exportbehandlung auf dieselbe Funktion stützen.
4. Einen Browser-Vertragstest mit **echtem Pyodide**, den festgelegten Ersatzmodulen,
   beiden Referenzeingaben, G=2/6 und dichtem Fall aufnehmen. Die Optionsmatrix
   aus `DEFAULT_OPTIONS`/`OPTION_RANGES` erzeugen; neue Optionen müssen auffallen.
5. Zusätzlich direkte Produzentenproben für alle drei Attribute, die natürlichen
   ID-Kollisionen und sichere Ablehnung unbekannter Ausgabe prüfen. Externe
   Ressourcen und Skripte dürfen keine Browser-Aktion auslösen.
6. Bei jeder Ersatzmodul- oder CFT-Aktualisierung (#37) Vertragstest,
   Vokabularvergleich und Referenzen verpflichtend ausführen. Ein unbekanntes
   Merkmal ist ein Prüfauftrag, keine automatische Erweiterung der Freigabeliste.

Die Umsetzung bleibt im bestehenden Issue #42. Ein zusätzliches Issue ist für
diesen begrenzten Umfang nicht erforderlich. Der folgende Abschnitt beschreibt
die anschließend vom Maintainer beauftragte Umsetzung.

## Umsetzung vom 12. Dezember 2026

- Eingehende Renderer-SVGs akzeptieren weiterhin kein `a`, `href` oder `title`.
  Titel und Quellenangaben des Exports entstehen getrennt als sichere DOM-Textknoten.
- `fill-rule` wird nur an `path` und nur als `nonzero`/`evenodd` angenommen;
  `clip-rule` zusätzlich nur direkt innerhalb einer `clipPath`-Definition.
  `text-decoration` ist auf `underline` an `text`/`tspan` begrenzt. Dies sind
  ausdrücklich überprüfte Ausnahmen; unbekannte Angaben werden nicht entfernt,
  sondern abgewiesen. Damit bleibt Claudes Grundsatz „im Zweifel ablehnen“ erhalten.
- Attribut-Namensräume sind festgelegt. Nur `xml:space` und die SVG-Wurzeldeklaration
  besitzen einen eigenen erlaubten Namensraum. CSS-Escape-Sequenzen in Attributen
  werden nicht akzeptiert. Namen und Annotationen werden weiterhin als Text behandelt.
- `svg-ids.js` prüft eindeutige IDs und im selben SVG auflösbare Clip-Bezüge.
  Selbst-/verschachtelte Clip-Verweise innerhalb einer `clipPath` werden abgewiesen.
  Anschließend schreibt dieselbe Hilfsfunktion IDs und Bezüge auf einer Kopie um.
- Der Viewer verwendet `cft-chart-<Instanz>-…` bzw. `cft-legend-<Instanz>-…`;
  der Export setzt zusätzlich seine eigenen `plot-`-/`legend-`-Präfixe über dieselbe
  Funktion. Die Originalgeometrie und die Eingabe-SVGs bleiben unverändert.

### Dauerhafter Nachweis

`tests/runtime/svg-contract.json` legt CFT, Pyodide, die drei Ersatzdateien samt
Commit/Prüfsummen, Optionsnamen/-grenzen und das erwartete Ausgabevokabular fest.
Ein geänderter Stand muss ausdrücklich geprüft werden. Der Vertrag testet den
festgelegten Stand; er verfolgt nicht automatisch den beweglichen Upstream-HEAD.

`tests/prepare-svg-contract.py` holt oder übernimmt ausschließlich Testdateien
nach `build/svg-contract/` und prüft ihre Bytes, bevor sie ausgeführt werden.
Ein negativer Test bestätigt, dass geänderte Bytes abgewiesen werden und das
Produktmanifest unverändert bleibt. Der Installer für lokale Testsites verwendet
nun dieselbe zentrale Festlegung.

`tests/browser/svg-contract.cjs` startet einen lokalen Server mit festen Assets
und führt echte Pyodide-Zeichenaufrufe aus. Die Worker-Erweiterung und die
kontrollierte Options-/Farbkonfiguration befinden sich ausschließlich unter
`tests/`; das Produktprotokoll erhält keine Testbefehle oder ausführbaren Eingaben.
Die CI installiert den exakt festgelegten Playwright-Stand und Chromium und führt
den Vertragstest nach den bestehenden Runtime-Tests aus.

Lokal bestanden 244 Diagramm-/Legendenpaare, 60 Optionsprofile, sieben akzeptierte
direkte Produzentenproben, die Ablehnung von Cairo-Link-Tags sowie 25 weitere
Negativprüfungen. Namen und Annotationen mit `<b>`, `&`, Anführungszeichen,
Sternchen, langem RTL-Text werden als Text angenommen; es gab keine externen
Ressourcenabrufe. O-Glyphen verwenden nachweislich ihre eigene Farbe sowohl in
der Papierpalette als auch im kontrollierten Gramps-Farbmodus. Dies implementiert
nicht die webtrees-Reader-Zuordnung aus #44 oder die Einstellungsoberfläche aus #24.

[Prüfergebnis und Grenzen](reports/svg-contract-2026-12-12.json).
