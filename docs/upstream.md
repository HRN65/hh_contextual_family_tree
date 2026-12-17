# Originalquellen und Arbeitsweise

- Original: <https://github.com/jlmborges/ContextualFamilyTrees>
- Fork: <https://github.com/hartenthaler/ContextualFamilyTrees>
- Aktueller Pin: `874dbbf513e51b382c01f23f9340b36065e62b79` (CFT 1.0.0 Stable).
- Quellcode: `source/CFTGramplet/`; insbesondere `cft_preprocessing.py`,
  `cft_gramps_adapter.py`, `cft_cairo_renderer.py`, `cft_viewport.py` und `cft_person_details.py`.
- Lizenz des Originals: GPL-2.0-or-later, © José Luís Cabral de Moura Borges.

Lokal liegt der Fork neben `webtrees-modules` im Verzeichnis `ContextualFamilyTrees`.
`origin` verweist auf Hartenthalers Fork, `upstream` auf Borges' Repository.
Für Beiträge zum Original dort einen eigenen Branch verwenden. Die PHP-/SVG-
Portierung und ihre Issues gehören in das webtrees-Repository `hh_contextual_family_tree`.

Die Referenztests binden den gepinnten Python-Stand ein. Spätere Änderungen am
Original werden bewusst übernommen und im Changelog mit Commit dokumentiert.
Die beiden gepinnten Originaldateien sind jetzt unverändert unter
`resources/runtime/` paketiert; ihre Prüfsummen und Lizenzen werden geprüft.
Die drei GPL-freigegebenen Gramps-Connect-Stand-ins sind inzwischen unverändert
paketiert und aktiviert (#49/#50); der Maintainer-Servertest war erfolgreich.

Der Harness prüft die exakten Bytes der Python-Referenz. Unter Windows muss
`cft_preprocessing.py` deshalb mit den LF-Zeilenenden des Git-Blobs vorliegen.
`core.autocrlf=true` kann beim Checkout CRLF erzeugen und allein dadurch die
Prüfsumme verändern. Lokal wurde nach Prüfung des sauberen Dateistands der
unveränderte gepinnte Git-Blob mit LF verwendet; der Python-Code blieb unverändert.

Fachliche Referenz: Borges (2019), *A contextual family tree visualization design*,
Information Visualization 18(4), 439–454, DOI 10.1177/1473871619845095.

Pyodide 314.0.8 (MPL-2.0) und Python 3.14.2 sind mit Paketmetadaten und
Lizenztexten unter `resources/runtime/licenses/` dokumentiert. Die GPL-3.0-or-later-
Freigabe der benötigten Gramps-Connect-Ersatzmodule ist seit Commit
`8a6d010a46b314e69bd339dc548243e654f37462` veröffentlicht und am 12. Dezember
geprüft (PR #176; der Rest des Projekts bleibt AGPL). Die drei Dateien sind bis
auf die Lizenzkopfzeilen unverändert. Die Paketierung aus #49 ist umgesetzt;
Aktivierung und Runtime-/Sicherheitsabnahme (#50) sind umgesetzt. Schwache Hardware: #51.
Der [Einbindungsbericht](runtime-integration.md) dokumentiert die reguläre
Auslieferung; Testvertrag und Produkt verwenden denselben GPL-Pin.

## Übernahme von CFT 0.9.3 (#45)

Festlegung auf `c1772e83b9c87a153642bf16578404f9af9fcf07` (11. Dezember 2026).
`cft_preprocessing.py` ist bytegleich mit 0.9.1: SHA-256
`2fdfe648357aff93192562fb6b348e3cc984f9424ba781a25d5cd547c32bf133`.
Renderer-SHA-256:
`7781ce70e6dd3400a8b72c16da3a22d7229d69b4f3d71e130334691b8efe93a6`.
Die neu erzeugten Referenzdateien unterscheiden sich nur in `upstream_commit`.

Die Originaldateien bleiben unverändert. Neue Pfeilkurven, Textmessung und
Vier-Kategorien-Legende stammen aus dem Original. Die deutschen Einträge
„Other“ → „Divers“ und „Unknown“ → „Unbekannt“ wurden zunächst entsprechend dessen
`de-local.po` übernommen. Mit #44 übernimmt das Modul diese Bezeichnungen direkt
vom jeweiligen Core und entfernt die eigenen vier Geschlechtsübersetzungen.
Neue Reader-Funktionen des Gramps-Adapters werden getrennt übernommen:
Geschlecht X (#44), Rufname (#46) und Wurzelauswahl
beider Partner (#47) sind inzwischen umgesetzt.
Die Herkunftskommentare der PHP-Reader nennen daher weiterhin den Stand ihrer
ursprünglichen Ableitung und ergänzen den aktuellen Compute-/Render-Pin.

Der Download-Cache der Originaldateien enthält nun den Commit im Dateinamen,
damit ein Versionswechsel keine alte Datei unter einem neuen Pin wiederverwendet.
Die unveränderte Prüfsummenkontrolle bleibt verpflichtend.

[Render-/Messnachweis](reports/upstream-093-2026-12-11.json) ·
[Native Referenz](images/cft-093-native.png) ·
[Pyodide-Ausgabe](images/cft-093-pyodide.png).

Aktualisierung vom 13. Dezember 2026: Die Paketierung und Runtime-Abnahme aus
#49/#50 sind lokal abgeschlossen; das reguläre ZIP enthält den aktivierten
Renderer mit Modul-Worker. Frühere Hinweise auf fehlende Bindings bzw. eine
noch ausstehende Aktivierung beschreiben den damaligen Stand. Hardware-Messung
auf einem echten schwachen Gerät bleibt #51. [Aktueller Einbindungsstand](runtime-integration.md).

## Übernahme von CFT 1.0.0

[Quellreihenfolge, Optionen, Prüfsummen und gezielte Abnahme](upstream-100.md).
Die früheren datierten Abschnitte halten historische Pins fest.
