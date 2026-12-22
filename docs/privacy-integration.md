# Datenschutzabgleich und Datenschutzhinweise (#27)

## Zusammenspiel mit hh_privacy_assistant

Der Privacy Assistant unterstützt administrative Prüfungen. Nach Bestätigung
setzt oder entfernt er an passenden Fakten `2 RESN CONFIDENTIAL`; über Sichtbarkeit
entscheidet weiterhin webtrees. Seine Alters-/Freigabefristen gehören nicht in CFT.

CFT prüft Baum-/Modulzugriff, Datensatz, Name, Verknüpfung und Fakt, bevor Daten
an den Browser gelangen. Ein geschütztes Taufereignis liefert keinen Geburtsersatz,
ein geschützter Tod weder Todesdatum noch Sterbealter, ein geschütztes Lebensereignis
keinen Hinweis für Layout-Schätzungen. Das gilt nach Setzen und nach Aufheben der
Beschränkung bei erneuter Anforderung. Die private Kinderglyphe bleibt getrennt
von diesen Faktenrechten und folgt ausschließlich der Core-Baum-Option (#43).

Es gibt keine passende öffentliche Sichtbarkeits-API im Assistant, die CFT
zusätzlich aufrufen müsste. Eine Pflichtabhängigkeit oder zweite Rechteverwaltung
wird nicht eingeführt. Der Assistant selbst wurde nicht verändert.

## Gezielt geprüft

`tests/core/PrivacyIntegrationTest.php` führt pro Core zwei kleine Prüfungen aus:

- Taufe als Geburtsersatz, Tod samt AGE und Beruf als Lebenszeichen, jeweils für
  ein Mitglied vor Schutz, mit `RESN CONFIDENTIAL` und nach dessen Entfernung.
  Jeder Lesevorgang beginnt mit frischem Core-Cache.
- Aufbau der optionalen `privacyNotices()`-Meldung nach dem Vertrag von
  hh_legal_notice: eine nicht sensible Anzeigepräferenz, keine Darstellungs-
  Drittanbieter zur Diagrammberechnung und drei konkrete Schutzmaßnahmen.
  Seit #60 wird zusätzlich der optionale GOV-Abruf als externer Dienst beschrieben.

Auf webtrees 2.2.6 und dem gepinnten 2.3-Core bestanden jeweils zwei Tests mit
30 Assertions. Die erste Prüfung bildet die wirksame GEDCOM-Änderung des Assistants
nach; sie behauptet keinen Test seiner Administrationsoberfläche. Keine vollständige
Suite, Browser-/Pyodide-, Last- oder Performance-Tests wurden für #27 ausgeführt.

## Angaben für hh_legal_notice

[Vertrag der optionalen Schnittstelle](https://github.com/hartenthaler/hh_legal_notice/blob/main/docs/privacy-notices-contract.md).

Das Modul bietet die optionale Methode `privacyNotices()` an. hh_legal_notice
kann sie erkennen; CFT benötigt dieses Modul nicht. Die Meldungen sind auf Deutsch
und Englisch vorhanden und enthalten keine konkreten Personen oder Datensätze.

- **Anzeigepräferenz:** `localStorage` speichert unter `hh-cft-legend-open` nur
  `1` oder `0` für geöffnet/geschlossen. Dieser Wert bleibt zwischen Besuchen
  erhalten, bis er geändert oder der Browserspeicher gelöscht wird. Er enthält
  keine Genealogie. Angemeldete Nutzer speichern darüber hinaus persönliche
  Darstellungsoptionen im webtrees-Nutzerprofil; auch diese enthalten keine
  Personen-/Familienkennungen. Gemeldet als `personal_data`, Kategorie `display-preferences`,
  `special_category: false`.
- **Schutzmaßnahmen:** serverseitige webtrees-Zugriffsprüfung, lokale Berechnung
  im Browser mit mitgelieferten Ressourcen ohne externen Darstellungsdienst und
  keine Speicherung der eigentlichen Diagrammdaten im lokalen Browserspeicher.
- **Drittanbieter:** Für die Diagrammberechnung wird kein externer Dienst verwendet.
  Bei gewählter GOV-Ortshierarchie ruft der Server beim Öffnen des Popups öffentliche
  Ortsobjekte über GOV4Webtrees und dessen Cache ab. An GOV gehen öffentliche
  GOV-Kennungen, Server-IP und technische Abrufdaten; keine Personennamen, XREFs
  oder Ereignisdaten. Zeitliche Auswahl erfolgt lokal. Diese optionale Nutzung
  steht in `third_party_services`; lokale PLAC-/LOC-Angaben benötigen sie nicht.
  Als Datenschutzhinweis (`privacy_url`) ist die
  [CompGen-Datenschutzerklärung](https://www.compgen.de/datenschutzerklaerung/)
  hinterlegt; die GOV-Startseite bleibt die getrennte Dienstadresse (`url`).
  Der einheitliche Name `GOV` und die Kennung `gov` ermöglichen eine gemeinsame
  Dienstangabe mit Großfamilie und Externe Orte, ohne deren Nutzungstexte zu verlieren.
  Der Nutzungshinweis bleibt bedingt formuliert, weil Nutzer GOV auch unabhängig
  von der Admin-Voreinstellung in ihren persönlichen Darstellungsoptionen wählen können.
  Normale Core-Funktionen wie Modul-Updates sind davon zu unterscheiden.

Die üblichen genealogischen Kategorien werden nicht als neue zusätzliche Datenart
oder DNA-Auswertung gemeldet. Die Verarbeitungsbeschreibung sollte ergänzend die
Darstellung im Browser und die vom Nutzer ausgelösten Exporte nennen. SVG-/PNG-
Downloads und Druck-/PDF-Dateien bleiben als nutzerseitig gespeicherte Kopien
bestehen und werden durch spätere Rechteänderungen auf dem Server nicht gelöscht.

## Kurzer ergänzender Beschreibungsvorschlag

Der Kontext-Familienbaum stellt die für den jeweiligen Nutzer freigegebenen
genealogischen Daten als Diagramm dar. Die Berechnung erfolgt im Browser mit
Ressourcen dieser Website, ohne Übermittlung an einen externen Darstellungsdienst.
Die Diagrammdaten werden dabei im Arbeitsspeicher verarbeitet. Auf Wunsch können
Nutzer Diagramme als Datei speichern oder drucken. Der Browser merkt sich außerdem
lokal, ob die Legende geöffnet oder geschlossen ist; diese Einstellung enthält
keine genealogischen Daten und kann durch Löschen des Browserspeichers entfernt werden.
Angemeldete Nutzer können zusätzlich persönliche Diagrammeinstellungen in ihrem
Nutzerprofil speichern und über den Einstellungsdialog zurücksetzen.
Freie Diagrammanmerkungen bleiben nur im Arbeitsspeicher der geöffneten Seite,
werden nicht an den Server geschickt und nicht im Profil oder Browserspeicher
abgelegt. Sie können in selbst gespeicherten Exporten und Ausdrucken enthalten sein.
Bei optional gewählten GOV-Ortshierarchien werden öffentliche Ortsdaten über
GOV4Webtrees vom Server abgerufen und zwischengespeichert. Dabei erhält GOV
öffentliche Ortskennungen und technische Verbindungsdaten des Servers, keine
Personennamen, Datensatzkennungen oder genealogischen Ereignisdaten.

Diese Angaben beschreiben Zweck, Datenfluss und Speichervorgänge. Angaben zur
Rechtsgrundlage und zu websiteweiten Fristen bleiben in der vom Betreiber
konfigurierten Datenschutzerklärung.
