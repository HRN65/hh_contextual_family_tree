# Originalquellen und Arbeitsweise

- Original: <https://github.com/jlmborges/ContextualFamilyTrees>
- Fork: <https://github.com/hartenthaler/ContextualFamilyTrees>
- Gepinnter Ausgangsstand: `c31170180e39a8dad9c0ac0f92847e2b61d234c5` (Gramplet beta 0.9.1).
- Quellcode: `source/CFTGramplet/`; insbesondere `cft_preprocessing.py`,
  `cft_gramps_adapter.py`, `cft_cairo_renderer.py`, `cft_viewport.py` und `cft_person_details.py`.
- Lizenz des Originals: GPL-2.0-or-later, © José Luís Cabral de Moura Borges.

Lokal liegt der Fork neben `webtrees-modules` im Verzeichnis `ContextualFamilyTrees`.
`origin` verweist auf Hartenthalers Fork, `upstream` auf Borges' Repository.
Für Beiträge zum Original dort einen eigenen Branch verwenden. Die PHP-/SVG-
Portierung und ihre Issues gehören in das eigenständige webtrees-Repository.

Die Referenztests binden den gepinnten Python-Stand ein. Spätere Änderungen am
Original werden bewusst übernommen und im Changelog mit Commit dokumentiert.
Bislang wurde kein Python-Code in das Laufzeitpaket des webtrees-Moduls kopiert.

Der Harness prüft die exakten Bytes der Python-Referenz. Unter Windows muss
`cft_preprocessing.py` deshalb mit den LF-Zeilenenden des Git-Blobs vorliegen.
`core.autocrlf=true` kann beim Checkout CRLF erzeugen und allein dadurch die
Prüfsumme verändern. Lokal wurde nach Prüfung des sauberen Dateistands der
unveränderte gepinnte Git-Blob mit LF verwendet; der Python-Code blieb unverändert.

Fachliche Referenz: Borges (2019), *A contextual family tree visualization design*,
Information Visualization 18(4), 439–454, DOI 10.1177/1473871619845095.
