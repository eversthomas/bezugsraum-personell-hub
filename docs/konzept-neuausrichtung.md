# Konzept: Neuausrichtung von Personal Hub

Stand: 2. Dezember 2026. Nur Konzept, kein Auftrag zum Bauen.

Dieses Dokument löst die fachliche Richtung des [Umsetzungskonzepts](umsetzungskonzept.md) ab. Personal Hub war dort ein Organisationscockpit mit dem Kalender als Mittelpunkt, Projekte waren AP 9 nach dem Alltag. Künftig sind Notizen und Projekte der Schwerpunkt, der Leitstand der Einstieg, der Kalender die Übersicht am Rand.

Die technischen Leitplanken bleiben. Sie stehen in ADR 0001, 0003, 0006 und 0007: eigenes PHP ohne Framework, Vanilla JS ohne Build in der Anwendung, MariaDB, strikte Content-Security-Policy, ein Benutzer pro Installation, Zeiten in UTC, Anzeige in Europe/Berlin. Ein Wechsel auf SQLite ist nicht Teil dieser Richtung. Neue Migrationen beginnen bei `008` und sind wiederholbar (`IF NOT EXISTS`, `IF EXISTS`). Die Dateien `001` bis `007` bleiben unangetastet.

Kontext bleibt das Mittel, Beruf und Privat zu unterscheiden. Es gibt keine zweite Instanz und keine Zugriffstrennung. Die Nutzung bleibt auf eigene Gefahr, die Lizenz MIT.

Keine KI in dieser Ausbaustufe. Das Modell hält dafür stabile numerische IDs, einen Klartext je Seite und die bestehende Schnittstelle `/api/v1/` frei. Eine spätere Anbindung braucht kein Umbauen der Seiten.

## Zielbild

Personal Hub ist das persönliche Organisationssystem für eine Person. Notizen und Projekte tragen die Arbeit. Der Leitstand zeigt am Morgen, was jetzt Aufmerksamkeit braucht, und holt Vorhaben zurück, die liegengeblieben sind. Erfassen bleibt schnell und ohne Ablageentscheidung. Einsortieren ist ein späterer, leichter Schritt.

Ein Projekt sagt in einem Blick, wo die Sache steht, was der nächste Schritt ist und wann zuletzt daran gearbeitet wurde. GitHub kann diesen Stand aus Dateien ergänzen, die ohnehin beim Arbeiten entstehen. Übernehmen ist eine bewusste Geste.

Der Kalender zeigt Termine aus den bestehenden Quellen. Aus einem Termin wird keine Aufgabe. Die Bedienung soll keine zweite Pflege neben der eigentlichen Arbeit erzeugen.

## Begriffsmodell

| Begriff | Bedeutung |
| --- | --- |
| Notizbuch | Regal für Seiten. Ein Notizbuch gehört zu höchstens einem Projekt. Nachschlage-Notizbücher gehören zu keinem. Ein neues Notizbuch bekommt im selben Schritt einen ersten Abschnitt „Notizen“, damit sofort geschrieben werden kann. |
| Abschnitt | Register innerhalb eines Notizbuchs. Ordnet Seiten, trägt selbst keinen Status. |
| Seite | Ein Text. Entweder eine gewöhnliche Seite oder eine Entscheidung. Liegt in genau einem Abschnitt. |
| Projekt | Ein Vorhaben mit Status, „Wo stehe ich?“, „Nächster Schritt“ und Zeitpunkt der letzten Bearbeitung. Besitzt genau ein Heimat-Notizbuch. |
| Aufgabe | Etwas mit Fälligkeit, das abhakbar ist. Kann zu einem Projekt gehören. Wiederholung, Erinnerung und Kontext bleiben. Priorität kommt dazu. |
| Entscheidung | Eine Seite mit der Art „Entscheidung“. Dieselbe Suche, dasselbe Notizbuch, in der Projektansicht gesammelt. |
| Inbox-Eintrag | Unsortierte Erfassung. Wird später zur Aufgabe oder zur Seite, oder wird gelöscht. |
| Kontext | Einordnung wie heute: Arbeit, Gremium, Nebentätigkeit, Privat, Projekte. Keine Zugriffsschranke. |
| Repo-Verknüpfung | Ein GitHub-Repository, das an einem Projekt hängt. Nur gelesen. |

Beziehungen:

- Ein Notizbuch hat mehrere Abschnitte, ein Abschnitt mehrere Seiten.
- Ein Projekt hat genau ein Heimat-Notizbuch. Seiten dieses Notizbuchs gehören dadurch zum Projekt. Eine Seite wird nicht zusätzlich einem Projekt zugeordnet.
- Aufgaben bleiben eigene Einträge. Eine Aufgabe zeigt auf höchstens ein Projekt. Aufgaben ohne Projekt bleiben möglich.
- Eine Entscheidung ist eine Seite, keine eigene Ablage.
- Ein Inbox-Eintrag wird entweder zur Aufgabe am selben Datensatz oder erzeugt eine Seite und bleibt als erledigt markiert.
- Ein Projekt hat mehrere Repo-Verknüpfungen. Ein Repository hängt an höchstens einem Projekt, damit der Wiedereinstieg eine klare Heimat hat.
- Kontext hängt am Projekt, an der Aufgabe, an der Kalenderquelle und am Schnellzugriff. Eine Seite erbt die Einordnung über ihr Projekt, ein Nachschlage-Notizbuch kann selbst einen Kontext tragen.
- Fotos hängen am Inbox-Eintrag, an der Aufgabe oder an der Seite. Im Seitentext liegen keine frei platzierten Kästen und in der ersten Ausbaustufe keine eingebetteten Bilder.

Der bestehende Kontext mit dem Schlüssel `projekte` und der Bezeichnung „Projekte“ ist eine Farbe und ein Filter, kein Vorhaben. Die neuen Projekte sind eigene Datensätze. Die sichtbare Bezeichnung wird geändert, sobald der neue Name festliegt. Im Festlegungsgespräch stand dafür ein Platzhalter, kein fertiger Name. Zeigen in den eigenen Daten keine Quelle, kein Eintrag und kein Schnellzugriff auf diesen Kontext, wird die Zeile entfernt. Der Planungs-Standard, der `projekte` heute auf Outlook legt, zeigt dann auf den Kontext Arbeit. Solange Daten auf dem Schlüssel liegen, bleibt der Schlüssel, und nur die Bezeichnung ändert sich.

Ein neu angelegtes Notizbuch bekommt sofort einen ersten Abschnitt mit dem Titel „Notizen“, damit man ohne weiteren Schritt schreiben kann. Der Titel des Abschnitts lässt sich ändern.

## Datenmodell-Entwurf

Bestehende Tabellen, die bleiben: `users`, `login_attempts`, `trusted_devices`, `contexts`, `calendar_sources`, `calendar_events`, `quick_links`, `push_subscriptions`, `reminders`, `event_reminders_sent`, `settings`, `planned_blocks`. `items` bleibt die Tabelle für Inbox und Aufgaben. `item_media` bleibt für Fotos an diesen Einträgen.

`items.type = 'note'` wird nach der Migration nicht mehr gelesen. Die Zeilen bleiben zunächst archiviert, damit eine Sicherung sie noch enthält. Die Notiz-Oberfläche liest danach nur noch Seiten.

### Neue Tabellen

`notebooks`: `id`, `title`, `context` (nullable, Fremdschlüssel auf `contexts.key`), `project_id` (nullable, eindeutig: höchstens ein Notizbuch je Projekt), `position`, `created_at`, `updated_at`.

`sections`: `id`, `notebook_id`, `title`, `position`, `created_at`, `updated_at`.

`pages`: `id`, `section_id`, `kind` (`page` oder `decision`), `title`, `body_json` (kanonisches Dokument), `body_plain` (Klartext, von der Anwendung aus dem JSON erzeugt), `body_legacy` (nullable, das bisherige Markdown), `origin` (dieselben Werte wie heute: text, voice, photo, link, share), `position`, `client_uuid` (nullable, eindeutig), `created_at`, `updated_at`. Volltextindex über `title` und `body_plain`.

`page_media`: wie `item_media`, mit `page_id`. Eigene Tabelle, damit das Notiz-Modul keine Item-Tabelle beschreibt.

`projects`: `id`, `title`, `context` (nullable), `status` (`active`, `waiting`, `paused`, `done`, `archived`), `priority` (1 hoch, 2 normal, 3 niedrig, Standard 2), `where_text` („Wo stehe ich?“), `next_step` (kurzer Satz), `next_task_id` (nullable, zeigt auf `items.id`), `review_on` (bei `waiting` Pflicht, sonst leer), `last_touched_at`, `created_at`, `updated_at`. Der Status „wartet“ lässt sich nur mit Datum speichern. Das Feld ist mit heute plus 14 Tagen vorausgefüllt, in Europe/Berlin, und änderbar.

`github_connection`: genau eine Zeile. `token_encrypted`, `token_hint`, `created_at`, `last_ok_at`, `last_error`. Der Token wird mit dem bestehenden `Core\Crypto` verschlüsselt, wie die ICS-Adressen. Die Oberfläche zeigt danach nur den Hinweis.

`project_repos`: `id`, `project_id`, `owner`, `name`, `branch`, `last_pushed_at`, `last_sync_at`, `last_error`. Eindeutig über Projekt, Besitzer und Name.

`repo_commits`: `repo_id`, `sha`, `message`, `branch`, `committed_at`. Höchstens die letzten zehn je Repository.

`repo_issues`: `repo_id`, `number`, `title`, `updated_at`. Nur offene Issues, höchstens zwanzig, ohne den Issue-Text.

`repo_releases`: `repo_id`, `tag`, `name`, `published_at`. Die letzten fünf.

`repo_files`: `repo_id`, `path`, `sha`, `body` (Text, begrenzt), `fetched_at`. Nur die ausgewählten Pfade.

`repo_suggestions`: `repo_id`, `path`, `sha`, `excerpt`, `fetched_at`, `applied_at` (nullable). Der Vorschlag für „Wo stehe ich?“. `where_text` ändert sich erst, wenn der Vorschlag übernommen wird.

### Änderungen an bestehenden Tabellen

`items` erhält `priority` (Standard 2), `project_id` (nullable) und `sorted_page_id` (nullable). Inbox und Aufgabe teilen sich die Zeile weiter: Einsortieren als Aufgabe ändert `type`. Das ist ADR 0002, eingeschränkt auf diese beiden Arten.

`archived_at` und `deleted_at` sind zwei verschiedene Zustände. `archived_at` heißt aufbewahrt: migrierte Notizen und Inbox-Einträge, die auf ihre Seite zeigen. Diese Zeilen bleiben. `deleted_at` ist die Löschmarkierung. Löschen und Rückgängig setzen nur sie. Der Cron `items.purge` entfernt nur Zeilen, deren `deleted_at` älter als 24 Stunden ist, und fasst `archived_at` nie an.

`settings` nimmt die Schwellen des Leitstands auf. Keine neue Tabelle dafür.

Erinnerungen, Wiederholung und `client_uuid` der Inbox bleiben, wo sie sind.

### Regeln zum Modell

Seiten und Aufgaben sind bewusst verschiedene Dinge. Eine Aufgabe hat Fälligkeit, Haken, Wiederholung und Push. Eine Seite hat einen fortlaufenden Text. Beides in eine Tabelle zu zwingen, war für Markdown-Notizen richtig und wird für Notizbücher falsch. ADR 0002 gilt danach für Inbox und Aufgaben. Der vorgeschlagene ADR 0011 hält die Ausnahme fest.

`last_touched_at` am Projekt wird gesetzt, wenn sich eine Seite im Heimat-Notizbuch ändert, eine Aufgabe des Projekts geändert oder abgehakt wird, „Wo stehe ich?“ oder „Nächster Schritt“ gespeichert wird, oder ein Abruf neue Commits bringt.

`body_plain` schreibt der Server beim Speichern. Die Suche verlässt sich nicht auf den Browser. So bleibt der Klartext auch für eine spätere KI benutzbar, ohne dass heute ein Modell angebunden wird.

Es kommt keine `user_id` an die neuen Tabellen. Eine Installation hat einen Benutzer. Mehrbenutzer wäre ein neues ADR.

## Projekt: eigenes Objekt oder dasselbe wie Notizbuch und Abschnitt

Kriterium: wenig Pflege, keine doppelte Ablage.

### Variante A: Das Notizbuch ist das Projekt

Status, Wiedereinstieg und GitHub-Felder liegen auf dem Notizbuch. Abschnitte sind die Register. Seiten gehören zum Projekt, weil sie im Notizbuch liegen.

Vorteil: eine Ablage, ein Ort. Wer das Notizbuch öffnet, öffnet das Vorhaben.

Nachteil: Nachschlagewerke sind ebenfalls Notizbücher und würden Projektfelder tragen oder einen Sonderstatus brauchen. Ein abgeschlossenes Vorhaben archiviert dann das Regal mit, obwohl einzelne Seiten noch nachgeschlagen werden. Der Kontext bildet Lebensbereiche schon ab. Ein Notizbuch, das gleichzeitig Lebensbereich und Vorhaben ist, vermischt beides.

### Variante B: Der Abschnitt ist das Projekt

Das Notizbuch ist nur das Regal, oft deckungsgleich mit einem Kontext. Jeder Abschnitt, der ein Vorhaben ist, trägt Status und Wiedereinstieg.

Vorteil: mehrere Vorhaben liegen nebeneinander in einem Notizbuch. Nachschlage-Abschnitte bleiben ohne Status.

Nachteil: ein Vorhaben mit mehreren Registern (Entscheidungen, Protokolle, Material) braucht mehrere Abschnitte. Diese wieder zu bündeln ist genau ein Projekt-Objekt. Ohne diese Bündelung zersplittert der Wiedereinstieg.

### Variante C: Das Projekt ist ein eigenes Objekt und besitzt ein Notizbuch

Empfehlung. Das Projekt hat die Felder für Status, Priorität, „Wo stehe ich?“, „Nächster Schritt“, Wiedervorlage und die Repo-Verknüpfungen. Beim Anlegen entsteht ein Heimat-Notizbuch, oder ein vorhandenes Notizbuch wird zum Heimat-Notizbuch. Seiten, die in diesem Notizbuch liegen, gehören zum Projekt. Es gibt kein zweites Feld „Projekt“ an der Seite.

Aufgaben sind keine Seiten. Sie behalten die globale Liste und können zusätzlich auf das Projekt zeigen. Anlegen aus dem Projekt setzt diesen Bezug von selbst. Aus der Inbox ist die Projektwahl der eine Moment des Einsortierens, analog zur heutigen Kontextwahl.

Nachschlage-Notizbücher haben kein Projekt. Ein abgeschlossenes Projekt kann das Notizbuch behalten. Löst man die Bindung, bleiben die Seiten im Notizbuch liegen.

Pflegeaufwand: eine Seite einsortieren heißt, sie in einen Abschnitt zu legen. Damit ist die Projektzugehörigkeit entschieden. „Wo stehe ich?“ und „Nächster Schritt“ sind zwei Sätze, die der Leitstand zeigt. Sie werden nicht aus Aufgaben zusammengerechnet. GitHub schlägt den ersten Satz vor und überschreibt ihn nicht.

Was diese Variante bewusst nicht tut: eine Seite in einem Nachschlage-Notizbuch zusätzlich mit einem Projekt verknüpfen. Wer eine Seite im Projekt braucht, legt sie dorthin. Das vermeidet die doppelte Ablage, die ein freies Zuordnungsfeld erzeugen würde.

## Editor

Die heutige Notiz ist ein Markdown-Feld mit Vorschau (`league/commonmark`, HTML verworfen, `javascript:`-Links entfernt). Das bleibt der Ausgangspunkt der Migration und der Rückfall, falls der Rich-Text-Editor an der CSP scheitert. Ziel ist ein ruhiger Editor: Überschriften, Absätze, Listen, Betonung, Link, Zitat, Code, und Bilder im Text. Automatisches Speichern. Keine freie Leinwand, keine Textkästen, keine Schriftarten, keine Farben, in der ersten Stufe keine Tabellen. Fotos neben der Seite bleiben zusätzlich möglich.

Die CSP steht in `SecurityHeaders`: `script-src 'self'`, `style-src 'self'`, ohne `unsafe-inline`. Ein Editor, der nur mit eingebetteten Styles läuft, kommt nicht infrage. Die CSP wird für den Editor nicht gelockert.

### Optionen

| Option | Speichern | Suche und Export | CSP und Betrieb | Bewertung |
| --- | --- | --- | --- | --- |
| Markdown-Feld, wie heute | Markdown | Suche über den Text, Export unverändert, Sicherung trivial | Passt zur CSP. Kein neues Paket | Solide, aber kein ruhiger Rich-Text. Bleibt Rückfall und Migrationsquelle |
| Vendored Tiptap, fertiges Bundle unter `public/assets/js/vendor/` | JSON als Kanon, Klartext daneben | Suche über den Klartext. Markdown-Export bei Bedarf, mit Verlust jenseits der einfachen Auszeichnung. Sicherung speichert JSON, Klartext und die Bilddateien | Skript von der eigenen Domain. Schwebende Menüs von ProseMirror setzen Inline-Styles und fallen unter der heutigen CSP aus. Eine feste Werkzeugleiste aus Buttons kommt ohne diese Styles aus | Empfehlung, mit der Abnahmebedingung unten |
| `contenteditable` und HTML speichern | HTML | Suche über enttaggten Text. Export ist HTML | Wenig Code, aber unsicheres HTML muss serverseitig zerlegt werden. Das ist entweder ein neues Paket oder eine eigene Filterschicht mit XSS-Risiko | Abgelehnt |
| Vendored CodeMirror für Markdown | Markdown | Wie heute | CSP-tauglich, weiterhin Quelltext statt Ansicht | Für dieses Ziel zu nah am heutigen Feld |

### Empfehlung

Ein vendored Tiptap-Build, der außerhalb der Anwendung erzeugt und ins Repository gelegt wird. Die Anwendung selbst bekommt keinen Build-Schritt und kein npm. Das Bundle ist ein ES-Modul von der eigenen Origin. Lizenz MIT, Eintrag in `THIRD-PARTY-NOTICES.md`, sobald es eingebaut wird. Neue Composer-Pakete sind dafür nicht nötig.

Kanonisches Format ist das Tiptap-JSON eines engen Schemas: Absatz, Überschrift der Ebenen 2 und 3, Aufzählung, nummerierte Liste, fett, kursiv, Link, Zitat, Code, Trennlinie, Bild. Der Server prüft das JSON gegen dieses Schema und lehnt unbekannte Knoten ab. Daraus erzeugt er `body_plain`. Der Browser ist nicht die Quelle des Klartexts.

Ein Bild-Knoten verweist nur auf eine eigene Medien-ID aus `page_media`. Fremde Adressen, `data:`-URLs und Dateipfade sind ungültig und werden abgelehnt. Der Alt-Text ist optional und liegt im Knoten. Einfügen geht über einen Knopf, die Zwischenablage und Ziehen. Alle drei Wege laufen über die bestehende Foto-Verarbeitung: verkleinern, neu codieren, EXIF und Standort dabei entfernen, ausliefern nur nach Anmeldung. Die Datei liegt wie die heutigen Fotos unter `storage/uploads/`. Ein Bild, das nach dem Speichern in keinem Knoten mehr vorkommt, wird mit der Seite aufgeräumt. Die herunterladbare Sicherung und die Tageskopie (Etappe 1 und Etappe 6) schließen die Zeilen aus `page_media` und diese Dateien ein. Etappe 1 kennt die Tabelle noch nicht. Sobald sie existiert, gehört sie zum Sicherungsformat, sonst fehlt das Bild nach dem Einspielen.

HTML wird nicht gespeichert. Es ist als Kanon unsicher und für einen späteren Export ersetzbar. Markdown wird nicht kanonisch, weil der Weg zurück aus der Ansicht Informationen verliert. Für Menschen lesbar bleibt der Klartext, und ein Markdown-Export kann aus dem JSON erzeugt werden, wenn die Sicherung oder der Export ihn brauchen.

Automatisches Speichern: etwa eine Sekunde nach der letzten Eingabe, beim Verlassen des Feldes und wenn die Seite in den Hintergrund geht. Der Client sendet das `updated_at`, das er gelesen hat. Ist die Seite auf dem Server jünger, wird nicht überschrieben. Die Oberfläche sagt, dass ein anderes Gerät dazwischen gespeichert hat. Ein Benutzer, zwei Geräte: das ist der ganze Konfliktfall. Entwürfe ohne Netz liegen im `localStorage`, analog zur Erfassungswarteschlange, und gehen beim nächsten angemeldeten Öffnen hinaus. Der Service Worker speichert auch weiterhin keine authentifizierten Seiten.

Abnahmebedingung: der Editor muss mit der heutigen CSP funktionieren, geprüft im Browser ohne Konsolenfehler zu blockierten Styles. Schwebende Menüs werden nicht eingebaut. Scheitert das Bundle an der CSP, bleibt das Markdown-Feld, und der ADR 0013 wird abgelehnt statt die CSP zu öffnen.

Die Obergrenze des JSON liegt im Service, als Schutz vor einem eingefügten Rieseninhalt. Ein konkreter Wert wird beim Bau festgelegt. Heute gilt für Notizen 20 000 Zeichen.

## Leitstand: Regeln

Der Leitstand bleibt die Startseite `/` und der Dauer-Tab, auch auf dem Handy, einschließlich des Terminüberblicks für den heutigen Tag. Er bekommt keine Kalenderraster. Die Auswahl trifft ein PHP-Service, Schwellen liegen in `settings`, Tests laufen über PHPUnit. Leere Blöcke werden ausgelassen. Die Tabelle legt fest, was erscheint und in welcher Menge. Die genannte Reihenfolge ist die Ausgangsanordnung. Eine andere Darstellung darf dieselben Blöcke anders setzen. Sie darf die Auswahl nicht erweitern und keine Grenze aufheben.

| Block | Erscheint | Inhalt | Grenze | Sortierung |
| --- | --- | --- | --- | --- |
| Jetzt | Sobald heute ein Termin liegt, einer läuft, oder der nächste innerhalb von 36 Stunden beginnt | Der laufende Termin, der nächste im Horizont, darunter die übrigen Termine des heutigen Tages als eine Zeile aus Uhrzeit und Titel, aufklappbar | Laufend und nächster je eine Zeile, der Rest des Tages eine Zeile | laufend, dann der zeitlich nächste, dann die übrigen von heute |
| Handeln | Aufgabe überfällig, heute fällig, oder Priorität hoch und dabei ohne Datum oder innerhalb von 7 Tagen fällig | Titel, Datum, Priorität, Projektname wenn vorhanden | 8 | überfällig, dann Priorität, dann Datum |
| Wiedervorlage | Projekt `active` und `last_touched_at` älter als 14 Tage, oder Projekt `waiting` | Fällige Wartende mit „Wo stehe ich?“, „Nächster Schritt“ und Alter. Noch nicht fällige Wartende als eine Zeile mit Titel und Datum, aufklappbar. Darunter die ruhenden aktiven | Fällige Wartende alle. Künftige Wartende eine Zeile. Ruhende aktive 3 | fällige Wartende, dann die kompakte Zeile, dann die am längsten unberührten aktiven |
| Weiter | Projekt in den letzten 7 Tagen berührt und nicht schon unter Wiedervorlage | Titel und „Nächster Schritt“ | 3 | zuletzt berührt |
| Zuletzt | Seite in den letzten 3 Tagen geändert | Titel, Notizbuch, Abschnitt | 5 | `updated_at` |
| Eingang | Mindestens ein Inbox-Eintrag | Anzahl und der Titel des neuesten | 1 Zeile | — |
| Code | Verknüpftes Repo mit Push in den letzten 3 Tagen, oder ein noch nicht übernommener Vorschlag | Repository, jüngste Commit-Nachricht, Zeitpunkt. Liegt ein Vorschlag, der Satz „Neuer Stand aus dem Repo“ | 5 | jüngster Push |
| Schnellzugriff | Wie heute, sobald Links gepflegt sind | Unverändert | alle | bisherige Reihenfolge |

Ein Termin erzeugt keine Aufgabe und keinen Eintrag in „Handeln“. Priorität sortiert Aufgaben, nicht die Wiedervorlage. Die Wiedervorlage soll Liegengebliebenes zeigen. Hohe Priorität eines ruhenden Projekts ist dort ein Kennzeichen, kein Grund, ältere Vorhaben zu verdrängen. Ein Projekt im Status „wartet“ bleibt immer irgendwo in diesem Block sichtbar, auch vor seinem Datum und auch wenn die drei Plätze der ruhenden aktiven Projekte voll sind.

Erledigt eine Aufgabe, die als `next_task_id` hängt, verschwindet sie aus „Handeln“. Das Projekt bleibt unter „Weiter“ oder „Wiedervorlage“, und „Nächster Schritt“ bleibt der letzte Satz, bis er geändert wird. Es wird keine neue Aufgabe angelegt.

Einstellungen, Vorschlag: Ruheschwelle 7, 14, 30 oder 60 Tage, Standard 14. Aufgabengrenze 5, 8 oder 12, Standard 8. Horizont des nächsten Termins 12, 36 oder 72 Stunden, Standard 36. Block „Code“ ein oder aus, Standard ein. Alles andere ist bewusst nicht einstellbar, damit der Leitstand nicht selbst zur Pflege wird.

Die Sieben-Tage-Liste des heutigen Leitstands entfällt. Der heutige Tag bleibt im Block „Jetzt“, der Rest des Tages auf einer Zeile. Andere Tage und das Raster liegen auf der Kalenderseite. Uhr, Datum und Kalenderwoche stehen oben in der Kontextspalte. Ist die Spalte eingeklappt, zeigt die Kopfzeile rechts eine kompakte Zeile, zum Beispiel „Mi 2. Dez · KW 49 · 09:40“. Diese Angabe bleibt auf jeder angemeldeten Seite sichtbar. Die Ruheschwelle von 14 Tagen für aktive Projekte ist der Vorschlag in den Einstellungen und war nicht eigens bestätigt.

## GitHub

Ein Projekt kann mehrere Repositories tragen. Ein Repository hängt an einem Projekt. Der Abruf liest nur. Geschrieben wird auf GitHub nichts.

### Zugang

Ein Fine-grained Personal Access Token für die ganze Installation, nur Lesen: Contents, Issues, dazu das von GitHub verlangte Metadata. Der Token wird einmal eingegeben, verschlüsselt gespeichert, danach nur noch als Hinweis gezeigt, und kann ersetzt oder gelöscht werden. Er erscheint nicht im Log, nicht im JSON-Export und nicht in Fehlermeldungen.

OAuth baut diese Stufe nicht. Der Token entsteht bei GitHub und wird eingefügt.

Abgerufen wird ausschließlich `https://api.github.com`. Weiterleitungen auf andere Hosts werden verworfen. Zeitlimit und Größenlimit sind eng. Das ist bewusst strikter als der ICS-Abruf, weil das Ziel feststeht.

Private Repositories sind sichtbar, wenn der Token sie einschließt. Repositories außerhalb der Token-Auswahl existieren für die Anwendung nicht.

### Was geholt wird

Je Repository, im Cron und auf Knopf am Projekt:

- Zeitpunkt des letzten Push, zum Sortieren.
- Die zehn jüngsten Commits des Zweigs, der zuletzt bewegt wurde: Nachricht, Datum, Branch. Dafür zuerst die Branch-Liste, begrenzt, dann die Commits dieses Zweigs.
- Offene Issues: Nummer, Titel, Zeitpunkt. Der Issue-Text wird nicht gespeichert.
- Die letzten fünf Releases oder Tags.
- Die ausgewählten Dateien, nur Text, höchstens 100 KB je Datei, höchstens zehn Dateien.

Die Dateiauswahl startet mit einem Knopf „Dateien suchen“. Vorschläge, wenn sie im Repo liegen: die jüngste Datei `docs/stand-JJJJ-MM-TT.md`, dazu `docs/uebergabe.md`, `CHANGELOG.md` und `PROJECT.md`. Das Datum steckt im Dateinamen. Eine Datei, die diesem Muster nicht entspricht, wird nicht zum Vorschlag, auch wenn sie ausgewählt und mitgelesen wird. Unter mehreren passenden Dateien gewinnt das jüngste Datum. Die Auswahl wird gespeichert. Der Cron holt danach nur diese Pfade, er entdeckt nicht bei jedem Lauf neu.

Hat sich die SHA dieser Stand-Datei geändert, entsteht ein Vorschlag. „Wo stehe ich?“ bleibt unverändert, bis der Vorschlag übernommen wird. Übernehmen ersetzt `where_text` und merkt Pfad und SHA. Ein älterer Vorschlag wird nicht erneut angeboten.

Nur gepushte Arbeit ist sichtbar. Commits, die nur lokal liegen, fehlen. Diesen Satz zeigt die Projektseite neben der Verknüpfung.

### Rate-Limits, Fehler, Cron

Ein angemeldeter Abruf hat bei GitHub ein Budget von 5000 Anfragen pro Stunde. Ein Repository kostet wenige Anfragen (Metadaten, Branches, Commits, Issues, Releases, je ausgewählter Datei eine). Bei zehn Repositories bleibt das weit unter dem Budget. Sinkt das verbleibende Budget unter 50, pausiert der Lauf bis zum genannten Reset. Antworten werden mit ETag bedingt angefragt.

Der Minuten-Cron startet den Auftrag bei jedem Lauf. Der Auftrag holt nur, wenn der letzte Abruf mindestens 30 Minuten zurückliegt, analog zu den Kalenderquellen. `everyMinutes` am Cron-Auftrag bleibt ungelesen, damit Erinnerungen nicht seltener werden. Der Seiten-Nachlauf startet diesen Abruf nicht. Ein Knopf am Projekt holt dieses eine Repository sofort. Ein globaler Knopf ist nicht nötig.

| Lage | Verhalten |
| --- | --- |
| Token fehlt | Block „Code“ bleibt leer. Die Projektseite bietet das Einrichten an |
| 401, Token widerrufen oder zu schwach | Verbindung rot, letzter Stand bleibt, Hinweis zum Ersetzen |
| 404, Repo ohne Zugriff oder umbenannt | Diese Verknüpfung rot, die anderen laufen weiter |
| Datei fehlt | Diese Datei gelb, der übrige Abruf gilt |
| 403 wegen Rate-Limit | Pause bis Reset, letzter Stand bleibt |
| Netz oder 5xx | Letzter Stand bleibt, `last_error` gesetzt, nächster Cron versucht es erneut |

Commit-Nachrichten und Dateiinhalte sind Inhalte und werden nicht geloggt. Gespeichert werden sie, weil der Leitstand und die Suche sie zeigen.

## Migration der vorhandenen Daten

Zuerst entsteht eine herunterladbare Sicherung des heutigen Stands (Etappe 1). Erst danach wandern Notizen.

### Notizen

Für jede heutige Zeile `items.type = 'note'` und `archived_at IS NULL` entsteht eine Seite.

Das Ziel ist ein Notizbuch „Bisherige Notizen“. Je Kontext, der an solchen Notizen vorkommt, ein Abschnitt mit dem Kontextnamen. Notizen ohne Kontext liegen im Abschnitt „Ohne Kontext“. Titel, Kontext-Information und Fotos bleiben erhalten. Fotos ziehen von `item_media` nach `page_media`. Die Item-Zeile bekommt `archived_at` und `sorted_page_id`. Sie wird nicht gelöscht. `archived_at` ist diese Aufbewahrung, nicht die Löschmarkierung `deleted_at`. Die Notizliste liest sie nicht mehr, die Suche auch nicht, sonst erschiene jeder Text doppelt.

`body_legacy` behält das Markdown unverändert. `body_json` entsteht durch eine bestmögliche Umwandlung der Teilmenge, die der Editor kann: Absätze, Überschriften, Listen, Betonung, Links, Zitate, Code. Was die Umwandlung nicht abbilden kann, bleibt als Absatz im Klartext erhalten und zusätzlich vollständig in `body_legacy`. Es wird kein Markdown still verworfen.

`/export.json` nimmt die Seiten mit auf, sobald Notizen aus `items` verschwinden. Sonst würde der bisherige Export sie verlieren.

### Inbox

Die Inbox bleibt. Erfassen, Diktat, Foto, Share-Target und die Offline-Warteschlange legen weiter einen Eintrag `type = inbox` an.

Einsortieren als Aufgabe ändert den Typ, wie heute. Kontext, Fälligkeit und Projekt bleiben optional. Die Priorität ist beim Einsortieren wählbar, Standard normal, nie Pflicht. Ohne Projekt bleibt die Aufgabe in der globalen Liste.

Einsortieren als Seite legt eine Seite an. Ohne gewähltes Ziel liegt sie im Notizbuch „Unsortiert“, Abschnitt „Neu“. Der Inbox-Eintrag wird archiviert und zeigt auf die Seite. Fotos ziehen mit. Ein späteres Verschieben in ein anderes Notizbuch ist die eigentliche Ablage und gleichzeitig die Projektzuordnung, falls dieses Notizbuch einem Projekt gehört.

### Aufgaben

Aufgaben bleiben in ihren Gruppen: überfällig, heute, demnächst (7 Tage), später, ohne Datum. Filter nach Kontext bleibt, Filter nach Projekt kommt dazu. Innerhalb einer Gruppe sortiert die Priorität vor dem Datum. Wiederholung, Erinnerung um 8:00 Uhr Europe/Berlin und „Zeit reservieren“ bleiben.

Priorität ist neu: hoch, normal, niedrig. Bestehende Aufgaben starten als normal. Es gibt keine automatische Herleitung aus dem Kontext oder dem Datum.

## Navigation

Nur die Gliederung. Keine Anordnung auf dem Bildschirm, keine Maße.

Arbeitsbereiche, von oben nach unten: Leitstand, Projekte, Notizen, Aufgaben, Inbox, Kalender.

Darunter die bestehenden Pflegepunkte: Kalenderquellen, Planung, Benachrichtigungen, Schnellzugriff, Sicherheit. Dazu kommen Sicherung und der GitHub-Zugang.

Notizen öffnen das Regal: Notizbücher, darin Abschnitte, darin die Seitenliste, darin die Seite. Projekte öffnen die Liste der Vorhaben und daraus ein Projekt mit Status, den beiden Sätzen, den Aufgaben, den Entscheidungen und den Repositories. Der Kalender bleibt die eigene Seite mit den heutigen Ansichten.

Auf dem Handy trägt dasselbe Menü. Eine untere Tab-Leiste kommt nicht dazu. Der Leitstand bleibt die Startseite der installierten App. Shortcuts und Share-Target zeigen weiter auf die Erfassung.

## Kalender in der neuen Struktur

ADR 0008 bleibt gültig. Der Kalender ist eine eigene Seite mit der vollen Fläche. Der Leitstand enthält den heutigen Tag als Block „Jetzt“: laufender Termin, nächster Termin, die übrigen Termine von heute auf einer Zeile. Keine Woche, keine Agenda und kein Stundenraster auf dem Leitstand.

Rechts liegt eine einklappbare Kontextspalte. Sie zeigt einen Mini-Monat und den heutigen Tag als schlanke Liste aus Uhrzeit und Titel. In der Spalte gibt es kein Stundenraster und kein Wochenraster. Ein Klick auf einen Tag öffnet die Kalenderseite an diesem Tag. Ab 1280 px Breite ist die Spalte standardmäßig offen, darunter zu. Der gemerkte Zustand pro Gerät überschreibt diesen Standard. Die Schwelle liegt bei 1280 px, weil Icon-Leiste, Navigationsspalte und Kontextspalte zusammen etwa 600 px brauchen. Ab dieser Breite bleiben dem Inhalt rund 680 px. Bei 1100 px würde der Inhalt auf etwa 500 px schrumpfen.

Uhr, Datum und Kalenderwoche stehen oben in dieser Spalte. Ist sie eingeklappt, erscheint rechts in der Kopfzeile die kompakte Zeile aus Wochentag, Datum, Kalenderwoche und Uhrzeit. Diese Angabe ist immer sichtbar.

Quellen, Ansichten, Erinnerungen je Quelle, „Zeit reservieren“ und die vorgemerkten Blöcke bleiben. Personal Hub schreibt weiter in keinen Kalender.

Einordnung der offenen Punkte aus der Bestandsaufnahme:

| Punkt | Einordnung |
| --- | --- |
| Freie Zeit als eigene Ebene | Zurückgestellt. Freie Fenster sucht bereits „Zeit reservieren“ über `SlotFinder`. Ob eine eigene Ebene dazukommt, entscheidet sich nach den ersten Wochen mit dem neuen Leitstand |
| Übergänge als eigene Ebene | Zurückgestellt. Der Puffer liegt in den Planungseinstellungen und wirkt beim Vorschlagen von Fenstern. Dieselbe Entscheidung wie bei der freien Zeit |
| Horizont | Zurückgestellt. Der Block „Jetzt“ trägt den heutigen Terminüberblick. Ob eine verdichtende Zusatzansicht dazukommt, entscheidet sich nach denselben Wochen |
| Globaler Knopf „Jetzt aktualisieren“ | Behalten, klein, in der Kalender-Etappe. Der Cron bleibt der regelmäßige Weg. Der Knopf holt fällige Quellen sofort und benutzt dieselbe Sperre wie der Einzelabruf |
| Vorgemerkte Blöcke fehlen in der 2- und 4-Wochen-Ansicht | In derselben Etappe nachziehen. Tag, Woche und Agenda zeigen sie schon |
| „In Outlook öffnen“ im Termindetail | Außerhalb dieser Richtung. Die Reservierungslinks decken das Anlegen ab |
| Jahresübersicht, schreibender Zugriff | Bleiben außerhalb, wie ADR 0003 und die offene Entscheidung im Umsetzungskonzept |

## Sicherung

Drei Stufen, weil eine Passphrase und ein Cron nicht dasselbe leisten.

**Herunterladen.** Eine Datei, verschlüsselt mit einer Passphrase über libsodium (`crypto_pwhash` mit hohem Aufwands- und Speicherlimit, danach `crypto_secretstream`). Inhalt: die fachlichen Tabellen als JSON, die Dateien aus `storage/uploads/`, `config/keys/app.key`, eine Versionsdatei der Anwendung und der Name der zuletzt eingespielten Migration. Bilder im Text liegen in `page_media` und als Datei in `storage/uploads/`. Beide gehören in die Sicherung, sobald die Tabelle existiert. Die Passphrase wird nicht gespeichert und nicht geloggt.

Nicht enthalten: Programmcode, `config.php`, `storage/sessions/`, `storage/cache/`, `storage/logs/`, `login_attempts`, der Termin-Cache `calendar_events` und `event_reminders_sent`. Termine entstehen beim nächsten Quellenabruf neu. `config.php` bleibt draußen, weil das Datenbankpasswort zum Zielrechner gehört und nicht in die Sicherung wandert.

JSON statt eines MySQL-Dumps: die Wiederherstellung läuft im PHP des Hosters, ohne Shell-Zugriff auf `mysqldump`.

**Tägliche Kopie.** Der Minuten-Cron schreibt eine Kopie nach `storage/backups/`, verschlüsselt mit einem eigenen Schlüssel `config/keys/backup.key`. Aufbewahrung: sieben Tage und vier Wochen. Diese Kopie schützt vor einem beschädigten Datenbestand auf demselben Server. Sie schützt nicht vor dem Verlust des Servers, weil der Schlüssel neben den Daten liegt. Dafür ist die heruntergeladene Datei da. Der Seiten-Nachlauf startet keine Sicherung.

**Wiederherstellen im Installer.** Solange `config.php` fehlt, nach der Prüfung der Datenbank: „Neu einrichten“ oder „Aus Sicherung wiederherstellen“. Die Datei wird hochgeladen, mit der Passphrase entschlüsselt, die Version geprüft, die Tabellen in Fremdschlüssel-Reihenfolge gefüllt und `app.key` geschrieben. Enthält die Sicherung Benutzer, entfällt das Anlegen eines neuen Kontos. Die Funktion bricht ab, wenn in den Zieltabellen schon Zeilen liegen. Eine neuere Sicherung als der installierte Code wird abgelehnt.

Die herunterladbare Sicherung kommt vor der Notiz-Migration. Cron und Installer-Wiederherstellung kommen, wenn die neuen Tabellen stehen, damit das Format sie schon umfasst. Die erste Stufe liest das heutige Schema. Die spätere Stufe liest das dann gültige Schema. Die Versionsdatei in der Sicherung unterscheidet beides.

## Schlüsselabläufe für das Interaktionsdesign

Keine Entwürfe. Diese Abläufe entscheiden darüber, ob die Richtung im Alltag leicht ist.

1. **Erfassen und später einsortieren.** Ein Gedanke entsteht auf dem Leitstand, in der Inbox, per Diktat, Foto oder Share-Target, auch ohne Netz. Später wird er zur Aufgabe oder zur Seite. Als Seite landet er ohne weitere Frage in „Unsortiert“. Das Verschieben in ein Notizbuch ist die Ablage.
2. **Wiedereinstieg in ein Projekt.** Der Leitstand zeigt ein ruhendes oder zur Wiedervorlage fälliges Vorhaben mit den beiden Sätzen. Von dort aus sind die letzten Seiten, die offenen Aufgaben, die Entscheidungen und ein eventuell wartender GitHub-Vorschlag erreichbar.
3. **Wechsel zwischen Seite und Projekt.** Eine Seite im Heimat-Notizbuch gehört sichtbar zu diesem Projekt. Von der Seite aus sind die Nachbarseiten, die offenen Aufgaben und die beiden Sätze erreichbar, ohne die Seite zu verlassen und neu zu suchen.
4. **Leitstand am Morgen.** Dieselbe Seite wie sonst. Die Regeln bestimmen, was oben steht. Es gibt keinen eigenen Morgen-Modus.
5. **Unterwegs.** Erfassen, Nachschlagen einer Seite, den nächsten Schritt lesen. Langes Schreiben auf dem Handy ist möglich, weil automatisch gespeichert wird, und ist nicht der Hauptfall.
6. **Repo verbinden und einen Stand übernehmen.** Token einmal hinterlegen, Repository wählen, Dateien bestätigen, Vorschlag lesen, übernehmen oder liegen lassen.
7. **Nächster Schritt ist erledigt.** Die verknüpfte Aufgabe ist abgehakt. Der Satz bleibt stehen, bis er neu gefasst wird. Es erscheint keine automatisch erzeugte Aufgabe.
8. **Sichern und auf einer frischen Installation zurückholen.** Passphrase setzen, Datei laden, auf der neuen Subdomain im Installer einspielen.

### Offene Fragen zur Bedienung

Die fachlichen Empfehlungen oben sind getroffen. Offen ist, wie sich die Abläufe anfühlen sollen.

- Reicht ein Tipp „Seite“, der immer in „Unsortiert“ legt, oder soll die Inbox das Ziel-Notizbuch zeigen, ohne es zu erzwingen?
- Liegen Nachschlage-Notizbücher und Projekt-Notizbücher in derselben Seitenleiste, oder braucht die Notiz-Navigation eine Trennung dieser beiden Arten?
- Ist „Projekte“ ein eigener Menüpunkt, oder reicht der Leitstand als Liste, plus das Notizbuch?
- Soll eine Entscheidung nur eine gekennzeichnete Seite sein, oder zusätzlich eine kurze Liste von Sätzen auf der Projektseite?
- Wie sichtbar ist der Konflikt, wenn Handy und Rechner dieselbe Seite offen haben?
- Ist der GitHub-Vorschlag ein Ersatztext zum Übernehmen oder ein Vergleich zwischen bisherigem Satz und neuem Text?
- Wie viele Blöcke darf der Morgen zeigen, bevor der Leitstand wieder zur Liste wird? Die Regeln oben begrenzen jeden Block. Die Frage ist, ob alle acht Blöcke an einem vollen Tag gleichzeitig erscheinen dürfen.
- Reicht auf dem Handy Lesen und Erfassen, oder soll die Werkzeugleiste des Editors dort dieselbe sein wie am Rechner?
- Gehört Diktat nur in die Erfassung, oder auch in die offene Seite?
- Wie heißen Kontrollkästchen in einer Seite, und wann wird aus einem Haken eine echte Aufgabe? Eine Liste in der Seite ist kein Ersatz für Fälligkeit, Wiederholung und Erinnerung. Die Frage ist, ob der Editor sie trotzdem anbietet.
- Welche Bezeichnung ersetzt den Kontext „Projekte“? Die Regel umbenennen oder entfernen ist entschieden, der Name nicht.

## Etappen

Jede Etappe ist für sich benutzbar und endet mit einem Stand, den man täglich verwenden kann. Aufwand: S klein, M mittel, L groß. Migrationen ab `008`, wiederholbar. Die Schichtenregel gilt für alle neuen Module: SQL nur im Repository, kein HTML im Service, Module erreichen fremde Tabellen nur über den Service des anderen Moduls.

### 1. Sicherung zum Herunterladen (M)

Passphrase-Datei des heutigen Schemas, Uploads und `app.key`. Knopf unter Sicherheit. Noch kein Cron, noch keine Installer-Wiederherstellung.

Danach benutzbar: der heutige Hub, plus eine Datei, die vor dem Umbau außer Haus liegt. Die Notiz-Migration startet erst, wenn diese Datei erzeugt und an einem zweiten Ort geprüft wurde.

Technische Schuld: keine der genannten Stellen wird hier angefasst.

### G. Gestaltung (M)

Vor Etappe 2. Parallel zu Etappe 1 möglich, weil die Sicherung keine Vorlage trifft. Maßstab ist `docs/prototyp/gestaltung/`. Der Abgleich steht in `docs/design-abgleich.md`. Die Etappe ändert den Look der bestehenden Seiten. Sie baut den Leitstand nicht inhaltlich um. Projekte, Notizbücher, Wiedervorlage, Zuletzt und GitHub bleiben bei den Etappen 2 bis 4.

Fünf Schritte, jeder für sich auslieferbar:

1. Tokens. Warme Hell- und Dunkelwerte, ein dunkler Block, Radien 12 und 8 px, Schatten nur im Hellen, Schriftstufen, nichts unter 13 px.
2. Icons. Linien-SVGs statt Buchstaben, Lizenzdatei im Projekt.
3. Rahmen. Icon-Leiste, Navigationsspalte, Kopfzeile mit Pfad, Suche und „Festhalten“. Die Suche trifft die heutigen Notizen, Aufgaben und Inbox, gruppiert nach Art. Seiten kommen in Etappe 2 dazu. Der Schnellzugriff zieht in die Navigationsspalte. Die Karte auf dem Leitstand bleibt bis Etappe 3. Die Navigationsspalte ist von Anfang an ein Baum (Ebenen, Auf- und Zuklappen, aktiver Eintrag, Kontextmenü, Tastatur), auch solange die Einträge noch flach sind. Der Notizbaum selbst kommt in Etappe 2.

Seitenliste der Notizen, festgelegt: Icon-Leiste 68 px, Navigation 248 px, Seitenliste 240 px, Kontextspalte 280 px. Zusammen 836 px. Unter 1440 px Breite klappt die Navigation zu, die Icon-Leiste bleibt. Unter 1280 px bleibt die Kontextspalte zu, wie oben festgelegt. Unter 1100 px klappt auch die Seitenliste zu und öffnet sich über einen Knopf in der Kopfzeile. Ein gemerkter Zustand geht vor, außer das Fenster ist schmaler als 900 px: dann gilt das Off-Canvas-Menü.
4. Komponenten. Schwebende Karten, ruhigere Termine, Erfassung mit Mikrofon und Kamera, Inbox mit den zwei Hauptaktionen. „Festhalten“ öffnet die Erfassung über der aktuellen Seite, Taste `f`, solange kein Feld fokussiert ist. Der Aufgabenhaken bleibt links neben dem Titel.
5. Kontextspalte. Mini-Monat und der heutige Tag als Liste, wie im Abschnitt „Kalender in der neuen Struktur“ beschrieben.

Danach benutzbar: dieselben Seiten, im neuen Look. Die Wahl zwischen der Leitstand-Anordnung „Spalte“ und „Bühne“ fällt, wenn die Schritte 1 bis 4 live sind.

Schulden: Q-03 und Q-04 in Schritt 1, Q-08 in Schritt 2, Q-05 und ein Teil von Q-07 in Schritt 4. Neue CSS-Dateien, damit `views.css` nicht weiter wächst.

### 2. Notizbücher, Editor, Migration (L)

Tabellen `notebooks`, `sections`, `pages`, `page_media`. Vendored Editor mit der CSP-Abnahme. Automatisches Speichern, Konflikt über `updated_at`, Offline-Entwurf im `localStorage`. Bilder im Text über Knopf, Zwischenablage und Ziehen, nur als eigene Medien-ID, Alt-Text optional, dieselbe Foto-Verarbeitung wie bei Anhängen. Migration der Markdown-Notizen, Archivieren der alten Zeilen, `body_legacy`. Inbox legt Seiten in „Unsortiert“ an. Suche über Seitentitel, Klartext, Aufgaben und Inbox. `/export.json` enthält Seiten. Die Sicherung nimmt `page_media` und die Bilddateien mit.

Danach benutzbar: Notizen in Notizbüchern, die bisherige Erfassung, Aufgaben und Kalender wie zuvor. Die alte Notizseite leitet auf die neue.

Schulden: Q-02, indem die Notiz-Darstellung eine eigene CSS-Datei bekommt und `views.css` nicht weiter wächst. Q-09, indem das neue Modul von Anfang an in Controller, Service und Repository geschnitten ist. Q-10, indem Umwandlung, Schema-Prüfung und Suche in PHPUnit liegen. Der Editor selbst bleibt ohne JS-Testlauf, solange die Anwendung kein npm hat. Die Dashboard-Logik liegt später bewusst in PHP, damit sie testbar ist.

Scheitert die CSP-Abnahme, endet die Etappe mit Notizbüchern und dem Markdown-Feld. Die Struktur ist dann trotzdem da.

### 3. Projekte, Priorität, Leitstand (L)

Tabelle `projects`, Bindung des Heimat-Notizbuchs, `items.priority`, `items.project_id`. Projektliste und Projektseite mit den beiden Sätzen, Aufgaben, Entscheidungen und letzten Seiten. Leitstand nach den Regeln oben, ohne den Block „Code“. Schwellen in `settings`.

Danach benutzbar: der neue Einstieg. Ruhende Projekte kommen zurück. Aufgaben haben Priorität. Der Kalender bleibt über das Menü erreichbar. Die Schnellzugriff-Karte auf dem Leitstand entfällt, der Schnellzugriff bleibt in der Navigationsspalte.

Schulden: Q-10 für die Regelauswahl in PHPUnit. Q-01, indem der Leitstand eine eigene Vorlage und ein kleines Skript bekommt und nicht in `leitstand.js` anwächst. Q-09 an der neuen Projektgrenze zu Items und Calendar: der Leitstand spricht die Services an.

### 4. GitHub-Import (M)

Token, Verknüpfungen, Abruf per Knopf und Cron, Dateiauswahl, Vorschlag für „Wo stehe ich?“. Der Leitstand zeigt den Block „Code“. Die Suche nimmt die gespeicherten Datei-Klartexte und Commit-Nachrichten auf.

Danach benutzbar: ein Vibe-Coding-Projekt, dessen Stand aus dem Repo vorgeschlagen wird. Ohne Token bleibt alles aus Etappe 3 unverändert nutzbar.

### 5. Kalender an den Rand (S)

Die sichtbare Kontextspalte entsteht in Etappe G. Diese Etappe bleibt der funktionale Rest: globaler Abruf mit gemeinsamer Sperre. Vorgemerkte Blöcke in der 2- und 4-Wochen-Ansicht. Freie Zeit, Übergänge und Horizont bleiben zurückgestellt und werden in dieser Etappe nicht gebaut. Der Block „Jetzt“ stammt aus Etappe 3.

Danach benutzbar: derselbe Kalender, mit dem einen Knopf, der heute fehlt, und mit Vormerkungen in allen Ansichten, die Termine zeigen.

Schulden: Q-01 nur in dem Maß, in dem `leitstand.js` für den Knopf und die Monats-Vormerkungen angefasst wird. Ein Zerlegen der Datei ist ein eigenes Paket, wenn der Eingriff sonst unübersichtlich wird. Q-02 wird dabei nicht flächig umgebaut.

### 6. Sicherung vollständig (M)

Tägliche Kopie mit Rotation. Installer-Weg „Aus Sicherung wiederherstellen“ für das dann gültige Schema. Die herunterladbare Datei aus Etappe 1 spricht dieses Schema ebenfalls. `page_media` und die Bilddateien aus dem Text sind darin enthalten.

Danach benutzbar: eine frische Subdomain kann aus der Passphrase-Datei werden. Der Cron hält auf dem Server sieben Tageskopien und vier Wochenkopien.

## Risiken

- Der Tiptap-Build braucht Inline-Styles. Dann bleibt Markdown. Die Notizbücher sind davon unabhängig, der Komfort des Editors nicht.
- Die Markdown-Umwandlung bildet nicht jede bestehende Notiz satzgenau ab. `body_legacy` mildert das, ersetzt aber kein Gegenlesen der eigenen Texte.
- Zwei offene Geräte können denselben Absatz anfassen. Last-write-wins wäre falsch. Die `updated_at`-Prüfung verhindert das Überschreiben und erzeugt dafür einen Moment, in dem eine Seite neu geladen werden muss.
- Ein Lese-Token sieht private Repositories. Er ist ein Geheimnis wie die ICS-Adressen, mit größerer Reichweite, weil Dateiinhalte dazukommen. Verschlüsselung, Hinweis statt Token, festes API-Ziel und kein Log von Inhalten sind die Gegenmaßnahmen. Ein zu breit ausgestellter Token ist eine Entscheidung bei GitHub, die die Anwendung nicht korrigieren kann.
- Die Tageskopie liegt auf demselben Server wie die Daten. Nur die heruntergeladene Datei ist eine Sicherung gegen Serververlust. Eine vergessene Passphrase macht diese Datei unbrauchbar. Die Anwendung kann sie nicht zurücksetzen.
- Der Leitstand wird wieder zur Liste, wenn die Grenzen pro Block hochgesetzt werden oder leere Zustände doch Platzhalter zeigen. Die Regeln lassen Blöcke weg. Daran sollte die Umsetzung festhalten.
- Die Volltextsuche von MariaDB ignoriert sehr kurze Wörter und kennt kaum deutsche Flexion. Die Suche ist eine Teilzeichen-Suche über den Klartext für kurze Anfragen und sonst der Volltextindex. Sie wird keine linguistische Suche.
- `leitstand.js` und `views.css` bleiben groß, wenn die Kalender-Etappe nur den kleinen Eingriff tut. Das ist gegenüber einem Umbau mitten in der Neuausrichtung das kleinere Risiko.

## Festlegungen

Angenommen am 2. Dezember 2026. Die ADRs 0011 bis 0016 tragen den Status „angenommen“.

1. Variante C für Projekte: eigenes Objekt mit genau einem Heimat-Notizbuch. Seiten haben kein eigenes Projektfeld.
2. Editor: vendored Tiptap, JSON plus Klartext, CSP bleibt unverändert, sonst Markdown.
3. Etappe 1 ist die Sicherung zum Herunterladen, vor jeder Migration.
4. „Als Seite“ ohne Ziel legt nach „Unsortiert“. Das Verschieben ist die Ablage.
5. Entscheidung ist eine Seitenart, keine eigene Tabelle.
6. Priorität in drei Stufen, Standard normal, an Aufgaben und Projekten. Bestehende Aufgaben werden normal. Beim Einsortieren aus der Inbox ist sie optional wählbar und nie Pflicht.
8. Ein GitHub-Token für die Installation, nur lesend, Vorschlag überschreibt „Wo stehe ich?“ nicht. Die Stand-Datei heißt `docs/stand-JJJJ-MM-TT.md`.
10. Die Tageskopie ist mit einem Serverschlüssel verschlüsselt. Die Datei gegen Serververlust ist die Passphrase-Sicherung.
11. Ein Repository hängt an höchstens einem Projekt.

Dazu entschieden: Der Status „wartet“ verlangt `review_on`. Das Feld ist mit heute plus 14 Tagen vorausgefüllt und änderbar. Ein wartendes Projekt verschwindet nicht vollständig vom Leitstand. Ein neues Notizbuch bekommt einen ersten Abschnitt. Der Block „Jetzt“ zeigt zusätzlich die übrigen Termine des heutigen Tages auf einer aufklappbaren Zeile. Der Leitstand bleibt der Dauer-Tab für den Terminüberblick.

Gestaltungs-Etappe G, entschieden am 2. Dezember 2026: Die Kontextspalte wird gebaut, einklappbar, Standard offen ab 1280 px, darunter zu, Zustand pro Gerät gemerkt. Ein Tag darin öffnet die Kalenderseite an diesem Tag. Uhr, Datum und Kalenderwoche stehen oben in der Spalte und, wenn sie eingeklappt ist, kompakt rechts in der Kopfzeile. Die Suche ab Schritt 3 umfasst die heutigen Notizen, Aufgaben und Inbox. Der Schnellzugriff liegt in der Navigationsspalte. Die Anordnung des Leitstands, Spalte oder Bühne, bleibt offen, bis die Schritte 1 bis 4 live sind.

Zurückgestellt, nicht gestrichen: Freie Zeit, Übergänge und Horizont. Die Entscheidung fällt nach den ersten Wochen mit dem neuen Leitstand. Der globale Abruf-Knopf kommt in Etappe 5.

Offen bleibt die Ruheschwelle für aktive Projekte. 14 Tage ist der Vorschlag in den Einstellungen. Offen bleibt außerdem die neue Bezeichnung des Kontexts `projekte`.

Die Bedienfragen im Abschnitt „Offene Fragen zur Bedienung“ gehören zum Interaktionsdesign.
