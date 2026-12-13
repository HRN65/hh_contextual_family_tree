# CFT in Gramps Connect: Analyse und Folgerungen

> Historische Analyse vom 6. Dezember. Aktuell sind die benötigten drei Stand-ins
> unter GPL-3.0-or-later freigegeben und regulär eingebunden (#49/#50).
> Die AGPL-Angaben unten beziehen sich auf den damaligen Stand bzw. die übrige
> Gramps-Connect-Anwendung. [Aktuelle Abstimmung](coordination.md).

Stand: 6. Dezember 2026 (Claude). Code-Review, keine Live-Prüfung. §5 ergänzt um den Blogbeitrag vom 6. Dezember 2026.

| Quelle | Stand |
|---|---|
| Discourse-Thread, Beiträge #41–#49 | 4.–5. Dezember 2026, <https://gramps.discourse.group/t/introducing-the-contextual-family-tree-cft-gramplet-beta-0-9-1/10288?page=3> |
| `dsblank/gramps-connect` | `d78435630b0d255d2c4e299cfd26dbd2a900b479` (5. Dezember 2026), Lizenz **AGPL-3.0-or-later** |
| CFT-Original | `c31170180e39a8dad9c0ac0f92847e2b61d234c5` |

## 1. Was Gramps Connect macht

Gramps Connect (GC) ist ein Browser-Frontend für die Gramps Web API mit Desktop- und Docker-Betrieb. Gramplets laufen in Python per **Pyodide** in einem Web Worker (`app/src/pyodidePoc/pyodideWorker.ts`).

**CFT wird nicht portiert.** Der Original-Code läuft unverändert:

| Baustein | Datei in GC | Funktion |
|---|---|---|
| Gramplet | `gramplet-store/source/contextual-family-trees/gramplet.py` (80 Zeilen) | ruft `snapshot()`, `compute()` und `paint()` aus dem Original auf |
| Manifest | `…/manifest.json` | lädt `cft_preprocessing.py`, `cft_gramps_adapter.py` und `cft_cairo_renderer.py` von GitHub, **gepinnt auf `c311701`** (derselbe Stand wie bei uns), Lizenz GPL-2.0-or-later, Autor Borges |
| Cairo-Ersatz | `scripts/pyodide-stubs/cairo/__init__.py` (893 Zeilen) | Teilmenge von pycairo (Pfade, Bögen, Füllungen, Striche, Dashes, Clipping, Transformationen, Text) zeichnet **als SVG** auf. Textbreiten kommen aus `OffscreenCanvas.measureText`. Nicht unterstützt: Verläufe, Bildquellen, PNG/PDF |
| Pango-Ersatz | `scripts/pyodide-stubs/gi/repository/Pango.py`, `PangoCairo.py` (ca. 480 Zeilen) | Text-Layout für den Renderer |
| Datenzugriff | `sync_db` | synchroner DB-Adapter über die Web API mit Batch-Vorabladen |
| Interaktion | im Gramplet | Hit-Regionen aus `paint()` werden zu SVG-Links `#/person/<handle>` (Cairo-Tag `TAG_LINK`) |

**Ablauf im Gramplet:**

- Ausgangsperson ist die ausgewählte Person, sonst die Startperson.
- `snapshot(db, person, G + 2)` liest die Daten, danach folgt `compute(people, h, m, G + 2, max_age)`.
- Die Scene enthält `visible_generations = G + 1`.
- `paint()` zeichnet auf eine Fläche von 1200 × 742 und liefert das SVG.
- Gibt es mehrere Wurzelpaare, erscheint eine Auswahlliste (nach Heiratsdatum).
- Das Fokuskind wird wie im Original gesetzt.
- Einstellbar sind nur Generationen (1–7) und Höchstalter.

**Datenschutz:** Die Gramps Web API filtert private Datensätze bereits auf dem Server. Das Gramplet sieht nur, was der angemeldete Nutzer sehen darf.

**Haltung des Autors (#49):** Er begrüßt die Integration, erlaubt eine abweichende Paketierung und verlangt nur Einhaltung der Lizenz und Namensnennung.

**Rückmeldungen im Thread (#42–#46), die auch uns betreffen:**

- Sterbedatum und Alter ragen bei kleinen Boxen über die Box hinaus. Der Autor empfiehlt, den Schriftfaktor zu verkleinern.
- Auf älterer Hardware fror das Gramplet beim ersten Aufruf ein (wird untersucht).
- Die Striche für weitere Ehen sind kaum sichtbar. Vorschlag: ein nummerierter Kreis über den Ringen.
- Eine unverheiratete Person als Wurzel zieht der Autor für eine spätere Version in Betracht.

## 2. Bestätigungen für unser Konzept

- **Festlegung auf einen Commit:** GC nutzt denselben Commit `c311701`. Abgleiche mit neuen Upstream-Ständen sind bei beiden Projekten bewusste Schritte.
- **Generationen-Offsets** (offener Prüfpunkt in `architecture.md`): GC übergibt `G + 2` an den Reader und an `compute()` und setzt `visible_generations = G + 1`. Das stimmt mit `docs/porting-notes.md` §3 überein. Der Punkt ist damit geklärt.
- **Filtern auf dem Server vor der Auslieferung** ist auch dort das Modell (D-01).
- **Wurzelauswahl** mit Paarliste nach Heiratsdatum und Fokuskind entspricht F-03.
- **Der Renderer läuft ohne Gramps.** `cft_cairo_renderer.py` importiert Gramps und Gtk nur optional (bei `ImportError` gibt es Rückfallwerte). Nötig sind nur `cairo` und ein übergebenes Pango-Paar.

## 3. Alternative für unseren Renderer (Variante P)

Unser TreeReader exportiert ohnehin `cft-people-map/1`, also genau die Eingabe von `compute()`. Damit ergibt sich eine Alternative:

```
webtrees (PHP)                     Browser
TreeReader ─ cft-people-map/1 ─►  Pyodide (Worker)
(Datenschutz, E-1, E-2)            ├ cft_preprocessing.compute()   (Original, gepinnt)
                                   ├ cft_cairo_renderer.paint()    (Original, gepinnt)
                                   └ cairo/Pango-Ersatz → SVG + Hit-Regionen
                                  JavaScript: Viewport, Popover, Orts-Icon, Tastatur, Export
```

| | Variante J (Port nach JS, bisheriger Plan) | Variante P (Original per Pyodide) |
|---|---|---|
| Aufwand | hoch: #9, #12–#14, #23 (Feinrouting aus 1.0.12–1.0.50) | gering für Aufbereitung und Zeichnen, mittel für den Ersatz und die Einbindung |
| Übereinstimmung mit dem Original | nur durch Tests gesichert | identisch |
| Upstream-Updates | jede Änderung nachportieren | neuen Commit festlegen und testen |
| Ladezeit, Größe | klein | Pyodide-Laufzeit mehrere MB, Start in Sekunden (**messen**) |
| Auslieferung (N-03, ohne CDN) | unkritisch | Pyodide-Dateien im Modul; `.wasm` siehe unten |
| Lizenz | GPL-3.0 | GC-Ersatzmodule sind **AGPL-3.0**: übernehmen (mit Netzwerk-Klausel), dsblank um GPL-Freigabe bitten oder eigene Ersatzmodule schreiben |
| Übersetzung | eigene `.po` | Renderer nutzt `_()` mit englischem Rückfall. Das modulweite `_` müsste von außen ersetzt werden (zu prüfen) |
| Popover, Orts-Icon, Tastatur | nativ | als JS-Schicht über den Hit-Regionen |
| Export | eigener Code | SVG direkt. PNG über Canvas. Vektor-PDF ist im Ersatz nicht enthalten |

**Hürden in webtrees** (am Core `main` `c0db2df` geprüft):

- `ModuleCustomTrait::getAssetAction()` liest jede Asset-Datei vollständig mit `file_get_contents` ein. Der MIME-Typ kommt aus `Mime::TYPES`. Dort fehlt `wasm`, also wird `.wasm` als `application/octet-stream` ausgeliefert. `WebAssembly.instantiateStreaming` erwartet `application/wasm`.
  - Lösungen: eigene Asset-Route mit korrektem Typ und Streaming, oder statischer Pfad. Ob das Laden mit falschem Typ trotzdem funktioniert, muss der Machbarkeitstest zeigen.
- Der Core setzt **keine** Content-Security-Policy (Grep ohne Treffer). Hoster oder Reverse-Proxies können aber eine setzen, die `wasm-unsafe-eval` erfordert.

Entscheidung über den Machbarkeitstest **CFT-37** (siehe `build/issue-updates/36-pyodide-spike.md`).

## 4. Weitere Folgerungen

| Folgerung | Wirkung im Projekt |
|---|---|
| Laufzeit im Browser früh messen (Einfrieren auf alter Hardware) | neue Anforderung N-08, gilt schon für Phase 1 |
| Striche für weitere Ehen sind wenig auffällig | offener Punkt O-5: mit dem Autor über eine sichtbarere Markierung sprechen (#34), Legende anpassen |
| Beschriftung bei kleinen Boxen | Testfall mit 6 Generationen und langen Namen in #3 bzw. #13 |
| Person ohne Partner als Wurzel | mit dem Fokuskind (F-03, Fall 3, F-24) abstimmen (#34) |
| Gemeinsames Paketformat mit GC | Langfristig könnten Autor, GC und wir dieselben gepinnten Quelldateien verwenden. Bei Variante P wäre unser Modul ein dritter Verwender desselben Codes |

## 5. Blogbeitrag „Contextual Family Trees“ (6. Dezember 2026)

Quelle: <https://dsblank.github.io/gramps-connect/blog/contextual-family-trees.html>. Die Arbeit begann in Gramps-Connect-Issue 118.

**Bedienung, die bereits auf dem unveränderten Original läuft:**

- Ein Klick auf eine Person öffnet Details zu Geburt, Heirat und Tod mit den Buttons „Bearbeiten“ und „make root“.
- Ein Doppelklick macht die Person zur Wurzel.
- Mausrad zoomt, Ziehen verschiebt. Buttons passen die Ansicht ein, exportieren als Bild und drucken.
- Das Diagramm lässt sich als verschieb- und skalierbares Fenster vergrößern.
- Einstellbar sind Generationenzahl und Höchstalter.
- Bei mehreren Partnern erscheint eine Partnerauswahl.
- Texte misst der Browser. Namen sind Links.

**Auslieferung:**

- Die Store-Version übernimmt die Dateien unverändert aus einer veröffentlichten Version von Borges und packt sie als Zip. Ein Versionswechsel ist ein bewusster Schritt.
- Daten werden familienweise gebündelt vom Server geladen.

**Fehlt in Gramps Connect (laut Beitrag):**

- Einstellungen für Schrift, Farben und Layout
- Legende
- Annotationen
- Ansicht unter Graphs
- Export in den Gramps-Layouts

**Nicht genannt:** Ladezeiten, Größen, Datenschutz und eine eigene Lizenz für den Gtk-, cairo- und Pango-Ersatz. Gramps Connect insgesamt steht unter AGPL-3.0-or-later.

**Folgerungen:**

| Folgerung | Wirkung |
|---|---|
| Die Interaktionsschicht über dem Original ist praktisch erprobt | stützt Variante P (E-7). #36 muss nur noch die webtrees-spezifischen Punkte und die Lizenz klären |
| Die Bedienung von Gramps Connect dient als Referenz | Bedienkonzepte in #11, #15–#17, #21, #22, #24 und #26 hinterlegt (`build/issue-updates/ui/`) |
| Legende und Einstellungen fehlen in Gramps Connect | unser Mehrwert: F-23, F-40/F-41. Bei Variante P bilden die Einstellungen die Optionen des Original-Renderers ab (`cft_preferences.py`) und keine eigene Geometrie |
| Der Gtk-Ersatz wird zur gemeinsamen Grundlage für Gramplets im Browser | Anfrage an Doug Blank (dsblank): eigenständiges Paket bzw. Lizenz zusätzlich unter GPL-3.0, gegenseitige Übernahme von Verbesserungen |

## 6. Entscheidung E-7 (7. Dezember 2026)

Der Maintainer hat **ausschließlich Variante P** gewählt. Die Gegenüberstellung
oben bleibt als Entscheidungsgrundlage erhalten; Variante J wird nicht umgesetzt.
Der [Machbarkeitstest](spike-pyodide.md) enthält Messwerte und Vergleichsbilder.
#9 entfällt; #10 liefert PeopleMap plus Popover-/Ortsdaten. #12–#14 und #23
werden durch #37 (Pyodide/Original-Renderer) und #38 (Hit-Regionen) ersetzt.
#15–#17 bleiben und setzen auf dem Original-SVG auf. Lizenzveröffentlichung,
Sicherheitsnachprüfung und ein echtes schwaches Gerät bleiben Abnahmepunkte
von #36 und der produktiven Einbindung, keine offene Architekturentscheidung.
