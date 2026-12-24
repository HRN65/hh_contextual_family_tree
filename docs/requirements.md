# Lastenheft: Contextual Family Tree für webtrees

Stand: 0.7, 8. Dezember 2026. Übertragen aus dem mit Claude erarbeiteten
Lastenheft v0.2 vom 5. Dezember 2026 und an die aktuellen Entscheidungen angepasst.
0.4: Folgerungen aus der [Gramps-Connect-Analyse](gramps-connect-analysis.md)
(N-08, offene Punkte O-5 bis O-7). 0.5: E-7 für ausschließlich Variante P entschieden.
Die folgenden Anforderungen sind Planung, keine Liste bereits fertiger Funktionen.

## Ziel und Abgrenzung

Das Modul `hh_contextual_family_tree` überträgt den CFT-Entwurf
von José Luís Borges nach webtrees. Vorfahrenpaare werden mit Lebensspannen,
Ehen, Kindern, Kindersterblichkeit, Ahnenschwund und Datenlücken dargestellt.

## Darstellungsregeln des Originals

- Das Wurzelpaar steht unten, die Vorfahren darüber in binären Paar-Slots.
  Slot 1 ist die Wurzel; die Elternpaare der beiden Partner liegen in 2k und 2k+1.
- Die vertikale Anordnung erfolgt nach Generationen. Einstellbar sind 1–6
  Ahnengenerationen, Standard 2; eine zusätzliche Hilfsgeneration liefert Anker.
- Personenboxen stehen paarweise nebeneinander. Ihre Höhe zeigt Lebensspannen
  mit gleichem Zeitmaßstab; Zeit läuft innerhalb der Box nach unten.
- Wurzelboxen sind um Faktor 1,5, Elternboxen um Faktor 1,25 verbreitert.
- Heiraten erhalten Ringe und bei bekanntem Datum eine Linie. Scheidung oder
  Annullierung werden mit gekreuzten Ringen und gegebenenfalls Trennungslinie markiert.
- Weitere Ehen werden an der Außenkante, fehlende Lebensspannen gestrichelt
  und geschätzte Geometrie durch Punktreihen gekennzeichnet.
- Kinder erscheinen in Geburtsreihenfolge. Glyphen unterscheiden direkte
  Vorfahren (a), Nachkommen vorhanden (g), Partner vorhanden (c), überlebtes
  Kindesalter (s), Tod mit 5–17 Jahren (m), Tod unter fünf Jahren (i) und
  unbekannten Verbleib (n). Vorrang: a, g, c, dann Alter/Lebenszeichen.
- Mehrfach vorkommende Paare werden einmal im ersten kanonischen Slot gezeichnet.
  Weitere Kanten verweisen darauf. Pfeile zeigen zusätzliche Vorfahren an.
- Geometrische Standardwerte: vermutetes Höchstalter 95, durchschnittliche
  Lebensspanne 65, Heiratsalter für die Aufbereitung 20, Kindesaltergrenze 18,
  Kleinkindaltergrenze 5. Der Renderer verwendet bei unbekanntem Heiratsjahr
  Geburt + 25 als geometrischen Anker. Diese zwei Heirats-Konstanten sind im
  Original unterschiedlich und dürfen beim Port nicht versehentlich vereinheitlicht werden.
- Schätzungen werden nie als erfasste genealogische Daten ausgegeben. Ein
  automatisch gewählter Zeitmaßstab beträgt mindestens 100 Jahre je Boxhöhe,
  manuell 100–250. Originalregeln und Sonderfälle werden durch Referenztests gesichert.

## Funktionale Anforderungen

| ID | Anforderung | Phase |
|---|---|---|
| F-01 | Einstieg im Menü „Diagramme“ und im Personenbox-Menü | 1 |
| F-02 | Parameter Person, optionale Familie, Generationen 1–6 (Standard 2) | 1 |
| F-03 | Wurzel: übergebene Familie; sonst eigene zugängliche Paare mit Auswahl; sonst biologisches Elternpaar mit Fokuskind; sonst Hinweis | 1 |
| F-04 | Neue Wurzel per Doppelklick; URL und Browser-Zurück funktionieren | 1 |
| F-05 | Button auf der Familienseite für diese Wurzelfamilie | 2 |
| F-06 | Kompakter Personentab mit Wurzel und zwei Ahnengenerationen | 2 |
| F-10 | Biologische Abstammung über sichtbare FAMC-Verknüpfungen mit PEDI birth oder ohne PEDI | 1 |
| F-11 | Bei mehreren vollständigen biologischen Elternpaaren erstes in FAMC-Reihenfolge verwenden und warnen | 1 |
| F-12 | CFT-Status M nur bei sichtbarem MARR; DIV/ANUL berücksichtigen; sonst O als Darstellungskonvention, keine historische Feststellung | 1 |
| F-13 | Geburt BIRT, ersatzweise CHR/BAPM; Tod DEAT, ersatzweise BURI/CREM; Datumsmodifikatoren erhalten | 1 |
| F-14 | Sichtbare datierte Ereignisse als Lebenszeichen nutzen, ohne postume Ereignisse und ohne BEF | 1 |
| F-15 | Wiederholte Ehen desselben Paares nach der Originalregel aufbereiten; Chronologie und Sonderfälle testen | 1 |
| F-20 | SVG nach den Darstellungsregeln des Originals | 1 |
| F-21 | Zoom, Verschieben und „An Fenster anpassen“ | 1 |
| F-22 | Personen-Popover mit zugänglichen Namen, Daten, Ehen und Personenlink | 1 |
| F-23 | Ein- und ausblendbare Legende mit Zitation | 1 |
| F-24 | Fokuskind vergrößern und beschriften | 2 |
| F-25 | Konfigurierbare Ortsanzeige in Personen-Popups: PLAC, lokale historische/heutige _LOC-Hierarchie und optionale GOV-Hierarchie; Quelle/Zeitbezug, datierte Varianten, verzögerter GOV-Abruf, PLAC-Formatwahl und Core-Datenschutz; siehe [Ortsvertrag](places.md) (#21/#60) | 2 |
| F-26 | Feinrouting einschließlich Rückwärtsankunft und nahezu senkrechter Linien | 2 |
| F-27 | Optionale Zeitachse mit einem Segment je Generation, vom Administrator freigegeben, vom Benutzer wählbar | 3 |
| F-28 | Freitext-Annotation im Diagramm-Dialog mit Position, Breite und Schriftfaktor; Export/Druck, nur im Arbeitsspeicher der Ansicht, keine Profil-/URL-/Browserablage (#32) | 3 |
| F-30 | SVG-Export unabhängig vom Zoom, mit Titel und Footer (Baum, Datum, Zitation) | 1 |
| F-31 | PNG mit Auflösungswahl und Vektor-PDF | 2 |
| F-40 | Admin-Vorgaben für Darstellung, Daten, Alter, weitere Ehen, Schätzparameter, Farben, Titel/Footer | 2 |
| F-41 | Nutzer dürfen Darstellungsvorgaben überschreiben, aber keine Datenschutzvorgaben lockern | 2 |

## Datenschutz

| ID | Anforderung |
|---|---|
| D-01 | Baum-, Modul-, Personen-, Familien- und Ereigniszugriff serverseitig prüfen; keine geschützten XREFs oder Daten ausliefern |
| D-02 | Bei nicht zugänglichen Vorfahren die weitere Verfolgung dieses Astes abbrechen; keine Struktur aus privaten Daten herleiten |
| D-03 | Kinderglyphen und Anzahlen nach Core-Sichtbarkeitsregeln und Baum-Option für private Beziehungen; keine Lockerung über Darstellungsoptionen |
| D-04 | Unsichtbare Fakten nicht für Schätzungen, Lebenszeichen, Status, Orte oder Warnungen verwenden |
| D-05 | Namens- und Beziehungssichtbarkeit getrennt von Datensichtbarkeit prüfen; Core-Einstellungen zu privaten Beziehungen respektieren |
| D-06 | Prüfpfade mit den bestehenden webtrees-Modulen abgleichen; keine eigenen konkurrierenden Datenschutzregeln schaffen |

Der frühe Entwurf schlug pauschale anonyme Glyphen für private Kinder vor.
Die Existenzanzeige folgt seit #43 der geprüften Core-Baum-Einstellung
(siehe Präzisierung D-03 unten); zusätzliche Fakt-/Linkrechte bleiben wirksam.
Ein generelles `canShow()` allein ersetzt diese Prüfung nicht.

## Nichtfunktionale Anforderungen

| ID | Anforderung |
|---|---|
| N-01 | webtrees 2.2 und 2.3, PHP mindestens 8.2 entsprechend den Core-Anforderungen; keine zusätzlichen Laufzeit-Composer-Abhängigkeiten |
| N-02 | Ziel unter 1 s für den Datenendpunkt bei sechs Generationen auf dokumentierter Shared-Hosting-Referenz; zusätzlich Renderzeit messen |
| N-03 | JavaScript und andere Ressourcen lokal ausliefern, keine CDN-Pflicht |
| N-04 | Standard-Themes, helle/dunkle Ansicht und Touch unterstützen |
| N-05 | Englisch und Deutsch; vorhandene Gramps-Übersetzungen prüfen und wiederverwenden, wo die Bedeutung gleich ist |
| N-06 | PeopleMap und Original-Ausführung im Pyodide-Worker mit gepinnten Quellen, Golden-Outputs und Referenz-SVG/Hit-Regionen absichern; kein PHP-Preprocessor-Port |
| N-07 | Tastatur, sichtbarer Fokus, ARIA und ausreichende Kontraste |
| N-08 | Browser-Laufzeit (Laden, erstes Diagramm, Neuzeichnen, Speicher) ab Phase 1 messen, auch auf älterer Hardware; kein Einfrieren der Seite, lange Arbeit außerhalb des UI-Threads |

## Entscheidungen

| ID | Entscheidung |
|---|---|
| E-1 | M nur mit MARR in FAM; ohne MARR keine Ringe und keine Heiratslinie |
| E-2 | Erstes vollständiges passendes Elternpaar in FAMC-Reihenfolge; PEDI birth und fehlendes PEDI bleiben gleichrangig, bekannte nichtbiologische Verknüpfungen werden ausgeschlossen. Warnungen bei mehreren Zuordnungen benennen die betroffene Person unter Beachtung des Namensschutzes; sie beziehen sich nicht automatisch auf die Root-Person |
| E-3 | Familienseiten-Button für webtrees 2.2 über ModuleGlobalInterface/JavaScript unabhängig von Gregs Antwort fortsetzen (8. Dezember 2026); Core-Hook für 2.3 separat in #20 abwarten. Spätere Umschaltung anhand des tatsächlich verfügbaren Interfaces, nicht allein anhand der Versionsnummer |
| E-4 | Zeitachse als Versuch im Modul-Adapter umsetzen; José Borges beurteilt danach das Ergebnis |
| E-5 | Aktualisiert durch #21: Ortsangaben im vorhandenen Personen-Popup; Quellen und PLAC-Format durch Admin und Nutzer wählbar, kein zusätzliches Orts-Icon |
| E-6 | Eigenständiges Modul ohne Großfamilien-Verlinkung (6. Dezember 2026); ursprüngliches Arbeitspaket 27 entfällt |
| E-7 | **Entschieden am 7. Dezember 2026 durch den Maintainer: ausschließlich Variante P.** Gepinnter Original-Code (`compute()`/`paint()`) läuft per lokalem Pyodide im Browser-Worker; kein PHP-/JavaScript-Port von Aufbereitung, Geometrie oder Routing. #9 entfällt; #12–#14/#23 werden durch #37/#38 ersetzt; #10 liefert PeopleMap plus Popover-/Ortsdaten; #15–#17 setzen auf dem Original-SVG auf |
| E-8 | **Entschieden am 7. Dezember 2026:** Die Pyodide-Laufzeit gehört zum Modulpaket; ein deutlich größeres ZIP ist akzeptiert. Große Assets zusätzlich als `.br`/`.gz` mitliefern; Auswahl nach `Accept-Encoding`, korrekte `Content-Encoding`-/`Vary`-/Cache-Header und unkomprimierter Rückfall. Kalten Transfer neu messen und Paket-/Transfergröße im README nennen (#37) |
| E-9 | **Entschieden am 9. Dezember 2026:** Das Diagramm bleibt in allen Themes ein weißes Papierblatt. Zwei Paletten: CFT-Papierpalette (Standard) oder Modulfarben über `use_gramps_colors` und `gramps.gen.config` im Worker. Bildschirm, Export und Druck verwenden dieselben Farben (#24/#28). Ergänzung vom 11. Dezember: Mit CFT 0.9.3 vier Geschlechtswerte männlich, weiblich, other und unbekannt; `SEX X` wird gemäß #44 zu `O` |

Die Architekturentscheidung ist verbindlich. Die GPL-3.0-or-later-Freigabe der
Ersatzmodule ist veröffentlicht und am 12. Dezember 2026 geprüft. #37 wird als
Runtime-Grundlage geschlossen; Produkt-Paketierung/Aktivierung (#49) und Runtime-/Sicherheitsabnahme mit
Modul-Worker/CSP (#50) sind am 13. Dezember lokal umgesetzt und geprüft.
Messungen auf einem echten schwachen Gerät bleiben unabhängig in #51 offen und blockieren nichts. #36 ist abgeschlossen; E-7 wird
dadurch nicht erneut zur Entscheidung gestellt. Siehe [Einbindungsstand](runtime-integration.md).

## Offene Punkte und Phasen

Adoption und Pflege bleiben als Gestaltungsfrage offen: alternative Wurzeln,
eigene Linien oder Glyphen und umschaltbare Ansichten mit dem Autor abstimmen.
Seine grundsätzliche Unterstützung des Ports liegt vor. Ein Repository und der
Upstream-Fork sind inzwischen angelegt; sie sind keine offenen Voraussetzungen mehr.
Die genaue Position des Familienseiten-Buttons und sein Hook müssen getestet werden.

| ID | Offener Punkt | Weg |
|---|---|---|
| O-5 | Weitere Ehen sind als Randstriche schwer erkennbar (Discourse #46: nummerierter Kreis vorgeschlagen) | mit dem Autor abstimmen (CFT-35), Legende |
| O-6 | Beschriftung läuft bei kleinen Boxen über (Discourse #42/#45) | Testfall sechs Generationen mit langen Namen (CFT-03, CFT-38) |
| O-8 | Durch José in CFT 0.9.3 geklärt: other mit eigener Farbe und Legende | Reader-Zuordnung `SEX X` → `O` mit #44 umgesetzt; Legendenbegriffe vom jeweiligen Core (2.3 Enum, 2.2 SexXValue). Vierte Modulfarbe in #24 |
| O-7 | Unverheiratete Person als Wurzel erwägt der Autor für eine spätere Version (Discourse #44) | Fokuskind-Lösung (F-03 Fall 3, F-24) mit dem Autor abgleichen (CFT-35) |

0. Grundlagen: Modul, CI, Testdaten, Referenz-Harness.
1. Lauffähiges Diagramm: Reader, Datenschutz, PeopleMap-Endpunkt, Pyodide/Original-SVG, Hit-Regionen und SVG-Export.
2. Integration: Familienseite, Personentab, Orte, Einstellungen und weitere Exporte.
3. Erweiterungen: Adoption/Pflege, Zeitachse und Annotationen in Abstimmung mit dem Autor.

Die vollständigen [Arbeitspakete](roadmap.md) enthalten die ursprünglichen Plan-IDs,
damit F-07 und CFT-27 nicht durch eine Neunummerierung versehentlich wieder auftauchen.

E-9 ist verbindlich: weißes Diagrammblatt und zwei Paletten über Renderer-Optionen, damit Export und Bildschirm
übereinstimmen. PDF zunächst über Browser-Druck prüfen (#25); eigener PDF-Export
nur bei konkretem Bedarf. Umsetzungsreihenfolge: #10 → #37 (ohne ungeprüfte
Ersatzmodule im Produkt) → #18 → #38/#15 → #16/#17.

Zur Zählung in der Oberfläche: G bezeichnet Vorfahrengenerationen oberhalb
der Wurzelfamilie; diese wird zusätzlich angezeigt. Die Auswahl ist ausdrücklich
so beschriftet. Der Datenvertrag G+2/G+1 bleibt erhalten. Der bereitgestellte
Modulstand enthält Runtime und Originalquellen, aber noch keine ungeprüften
Cairo/Pango-Ersatzmodule; siehe [aktuellen Umfang](runtime-integration.md).

## Präzisierung D-03 — 13. Dezember 2026 (#43)

Die Baum-Einstellung `SHOW_PRIVATE_RELATIONSHIPS` entscheidet über private Kinder:
bei 0 keine Glyphen, bei 1 ausschließlich Core-autorisierte neutrale Platzhalter.
Keine Namen, Kennungen, Geschlechter, Daten, Geburtsreihenfolge, Popups oder Pfade
zu privaten Vorfahren werden offengelegt. Explizite Fakt-/Linkrestriktionen bleiben
wirksam. Es gibt derzeit keine zusätzliche moduleigene Admin-Option dazu.

## Abnahmeentscheidung — 13. Dezember 2026

Der Maintainer schließt #36 ab. Messungen auf echter schwacher Hardware liegen
allein in #51 und sind keine Voraussetzung für Phase 2 oder weitere Freigaben.


## Ergänzung: Status von Eltern-Kind-Verknüpfungen (#61, 15. Dezember 2026)

Sichtbare FAMC-Verknüpfungen mit `PEDI birth` oder ohne PEDI werden auf `STAT`
geprüft. `disproven` schließt die Zuordnung aus biologischer Elternauswahl,
Kinderreihe und den daraus abgeleiteten Abstammungspfaden aus. `challenged`
bleibt enthalten und erhält einen Hinweis mit Familienkennung im Personen-Popup.
`proven`, fehlender oder unbekannter Status ändern die bisherige Zuordnung nicht.
Eine ausdrücklich widerlegte Zuordnung wird nicht durch einen doppelten FAMC-Link
zur selben Familie ohne Status wieder zugelassen. Eine andere, nicht widerlegte
Elternfamilie kann weiterhin ausgewählt werden. Bestehende PEDI-Regeln bleiben
wirksam; etwa `adopted` wird durch `STAT proven` nicht biologisch.

Nach Ausschluss aller verfügbaren biologischen Elternfamilien erscheint eine
Warnung, auch wenn dadurch keine Wurzelfamilie mehr gewählt werden kann. Hinweise
und Warnungen beruhen ausschließlich auf sichtbaren, wechselseitig bestätigten
FAMC-/CHIL-Verknüpfungen und freigegebenen Familien. Sie enthalten keine Angaben
zu geschützten Verknüpfungen oder deren Status.

Präzisierung zur Formulierung „nicht sichtbarer STAT“: In webtrees 2.2 und
2.3.0-dev ist STAT eine Unterangabe des FAMC-Fakts, kein selbstständiger Fakt mit
eigener Standard-RESN. Der Core prüft die Sichtbarkeit des FAMC-Fakts. Ist er
sichtbar und enthält keinen Status, gilt die Geburtkonvention. Ist er insgesamt
geschützt, wird die gesamte Verknüpfung ausgelassen; sie darf nicht aus dem rohen
GEDCOM als biologische Verbindung rekonstruiert werden. Es wird keine neue
moduleigene Sichtbarkeit für STAT-Unterzeilen erfunden. Die Fälle der Adoption
und alternativer sozialer/rechtlicher Ansichten in #29 sind davon unabhängig.

## Abstimmungsstand Reihenfolge und Namenslängen – 16. Dezember 2026

José hat die gespeicherte Kinder-/Partnerschaftsreihenfolge im Original-Issue #1 befürwortet. #55 wartet auf das nächste stabile CFT-Release und die veröffentlichte Schnittstelle; bis dahin bleiben Datenübergabe und Pin unverändert. Die chronologische Ereignisliste im Popup bleibt bestehen.

#64 bleibt auf Josés Wunsch für eine spätere Diskussion offen. Es gibt noch keine Entscheidung zu einem anderen Standard für Namenslängen oder zu flexiblen Boxbreiten. [Claudes Entwurf](64-name-length.md) schlägt eine im Modul aufgelöste Automatik und eine Schnelleinstellung vor; 30/12/9 sind zu prüfende Startwerte. Gespeicherte explizite Einstellungen sollen erhalten bleiben. CFT-Design und Renderer werden im Original-Repository, webtrees-spezifische Integration hier abgestimmt; gemeinsame Themen werden verlinkt.

## CFT 1.0.0 – 17. Dezember 2026

Die Abhängigkeit aus #55 ist erfüllt: Upstream 874dbbf liefert explizite Familien-
und Kinderreihenfolgen, die der Reader und Python-Adapter nun durchgängig erhalten.
Die `/1`-PeopleMap erhält optionale Felder, alte Eingaben bleiben unterstützt.
Popup-Ereignisse bleiben chronologisch; Sichtbarkeit und STAT gelten weiterhin.

Für #64 gilt nun der Upstream-Standard 25 statt des Automatik-Vorschlags. Hinzu
kommen `box_width_factor` und `long_return_offset_x/y`. Explizit gespeicherte
Einstellungen bleiben erhalten. #64 bleibt für die Grundsatzfrage offen;
eine Schnelleinstellung ist später neu zu bewerten. [Vertrag und Abnahme](upstream-100.md).
E-10 und die sozialen/rechtlichen Familien aus Original-Issue #2 bleiben separat offen.
