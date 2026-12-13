# Legende und Export (#16/#17)

Stand: 8. Dezember 2026. Implementiert und auf beiden gepinnten webtrees-
Cores geprüft. Die GPL-Lizenz ist inzwischen geprüft; Paketierung/Aktivierung
(#49) und Runtime-Abnahme (#50) bleiben offen. Alle
vollständigen Browserprüfungen verwenden die markierten lokalen Installationen
mit erfundenen Daten und den paketierten GPL-Bindings mit isolierter Testaktivierung. Diese Ersatzmodule sind
weder Bestandteil des Produkts noch des Entwicklungs-ZIP.

## Legende

„Legende“ öffnet eine separate Leiste neben dem Diagramm; bei schmalen Fenstern
steht sie darunter. Sie verdeckt das Diagramm nicht. Es werden dieselben
Glyphen benutzt: Der Worker ruft `paint_legend()` des unveränderten gepinnten
Original-Renderers auf. Es gibt keinen nachgebauten Glyphen-Renderer.

Der vorhandene Übersetzungshook wird auch für die Legende verwendet. Die beim
Python-Import angelegten Kinderbeschriftungen werden für den Legendenaufruf
temporär übersetzt und mit ihren Codes ergänzt; anschließend wird der
Originalzustand wiederhergestellt. Ein AST-Test gleicht die Originaltexte mit
den literalen gettext-Aufrufen des Moduls ab.

Die Legende zeigt Lebensspannen, Heirats-/Trennungszeichen, weitere Ehen,
bekannte biologische Eltern, unbekannte/geschätzte Datumsangaben und die
Kindercodes `n i m s c g a`. Die Zusatztexte unterscheiden ausdrücklich
Darstellungskonventionen von erfassten Fakten und erklären, dass gekreuzte
Ringe auch eine Annullierung darstellen. Die Borges-Zitation ist verlinkt.

Nur der Öffnungszustand wird unter `hh-cft-legend-open` als `0`/`1` in
`localStorage` gespeichert: keine Person, Familie, Abfrage oder SVG-Daten.
Bei gesperrtem Speicher funktioniert der Schalter ohne dauerhafte Speicherung.

## SVG und PNG

Das Menü „Export“ bietet SVG, PNG 1×/2×/4×, Drucken und die Option „Legende
einschließen“. Es verwendet das vollständige validierte Original-SVG, unabhängig
von Zoom, Pan und sichtbarem Ausschnitt. Die Interaktionsebene und Popover
werden nicht kopiert. Die unveränderte Plot-Grafik wird lediglich mit Titel,
Baumname, lokalem Exportdatum und der Borges-Zitation in ein Exportdokument
eingefügt. Optional kommt daneben die Original-Legende samt Zusatzhinweisen.

Die Original-Grafiken werden geklont, nicht verändert. IDs und lokale Clip-
Verweise erhalten getrennte Präfixe für Plot und Legende. Alle zusätzlichen
Texte entstehen als DOM-Textknoten; auch lange Wörter und Unicode im Baumnamen
werden umgebrochen. Es gibt keine externen Bilder, Font-Downloads oder
Konvertierungsdienste. Der Dateiname lautet `cft-<Familien-XREF>-<JJJJ-MM-TT>`
mit `.svg` bzw. `.png`; problematische Zeichen im XREF werden ersetzt.

PNG wird im Browser mit Canvas aus demselben SVG erzeugt. Die Auflösungswahl
skaliert beide Dimensionen. Die Bitmap ist auf 40 Millionen Pixel und 16.384
Pixel je Kante begrenzt; Fehler oder zu große Ausgaben führen zu einem Hinweis
auf eine kleinere Auflösung bzw. SVG. Objekt-URLs werden nach Gebrauch oder
Navigation freigegeben; ein abgebrochener View erzeugt keinen späten Download.

## Drucken und Abgrenzung zu #25

Ein temporäres gleichursprüngliches Druckdokument enthält ausschließlich das
Export-SVG. `@page` schlägt A4-Querformat mit 10 mm Rand vor; die Grafik ist auf
eine Höhe von 185 mm eingepasst. Browser-Kopf-/Fußzeilen können im Druckdialog
abgeschaltet werden. Seitenmenüs, Formulare und Interaktionselemente werden
nicht gedruckt. Das Dokument wird nach dem Drucken bzw. bei Navigation entfernt.

Die Browserprüfung kontrolliert den tatsächlichen Aufruf von `print()` und den
erzeugten Druck-DOM samt Stylesheet; der native Druckdialog wird dabei
abgefangen. Dies ist **keine** umfassende PDF-/Druckerfreigabe. Papierformat-
Überschreibungen, Schriften, Vektorerhalt und weitere Browser sind Bestandteil
von #25. PNG und die grundlegende Druckansicht aus dessen Planung sind bereits
in #17 vorgezogen; ein eigener PDF-Konverter ist nicht eingebaut.

## Nachweise

- `tests/browser/legend-export.cjs`: tatsächlicher Original-Renderer unter
  webtrees 2.2.6 und 2.3-dev; deutsche Legende, Speicherung des Öffnungszustands,
  schmaler Viewport, SVG mit/ohne Legende, identischer Export vor/nach Zoom/Pan,
  PNG-Signatur und Pixelmaße für 1×/2×/4× sowie isolierter Druck-DOM.
- `tests/browser/export-document.cjs`: Kollisionen von Clip-IDs, lange und
  spezielle Unicode-Metadaten, sichere Textausgabe, Textgrenzen, Dateiname und
  unveränderte Ausgangsgrafik, unabhängig von den Test-Ersatzmodulen.
- `tests/runtime/test_runtime.py`: Original-Legendentexte extrahierbar,
  unveränderte Upstream-Prüfsummen, komprimierte Adapterdateien und beide
  Golden-Outputs. Core-Tests prüfen den vollständigen deutschen Katalog.

Die lokal erzeugten SVG-/PNG-Artefakte wurden zusätzlich visuell geprüft.
Browser-Renderer-Prüfungen laufen weiterhin lokal und nicht automatisch mit
den Test-Ersatzmodulen in der CI. Die CI prüft die übrigen genannten Grundlagen.

Aktualisierung vom 13. Dezember 2026: Die Paketierung und Runtime-Abnahme aus
#49/#50 sind lokal abgeschlossen; das reguläre ZIP enthält den aktivierten
Renderer mit Modul-Worker. Frühere Hinweise auf fehlende Bindings bzw. eine
noch ausstehende Aktivierung beschreiben den damaligen Stand. Hardware-Messung
auf einem echten schwachen Gerät bleibt #51. [Aktueller Einbindungsstand](runtime-integration.md).
