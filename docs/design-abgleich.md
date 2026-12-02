# Abgleich: Anwendung und Gestaltungsprototyp

Stand 2. Dezember 2026. Nur Bestand und Vorschlag. Kein Code geändert.

Der Ordner `docs/prototyp/design/` ist im Projekt nicht vorhanden, auch keine Screenshots. Verglichen wurde der klickbare Prototyp unter `docs/prototyp/gestaltung/` (HTML, `tokens.css`, `tokens.md`, `gestalt.css`). Er entspricht dem Designauftrag: Icon-Leiste, einklappbare Navigation, schwebende Karten, Kontextspalte, Kopfzeile mit Pfad, Suche und „Festhalten“. Die älteren Entwürfe unter `docs/prototyp/interaktion/` sind nicht die Zielrichtung.

Bekannte Lücken des Prototyps (Hell/Dunkel, einzelne Schalter) fließen nicht in die Bewertung ein. Nicht übernehmen: Haken-Kreise über dem Aufgabentitel und Sätze wie „Annahme: …“ in der Oberfläche. In der Anwendung sitzt der Haken bereits links neben dem Titel (`views.css`, `.task`).

## 1. Bestand

Die Gestaltung liegt in vier Dateien, zusammen etwa 2100 Zeilen:

| Datei | Zeilen | Rolle |
| --- | --- | --- |
| `public/assets/css/tokens.css` | 186 | Farben, Abstände, Radien, Schatten, Schrift, Quellfarben |
| `public/assets/css/base.css` | 79 | Satz, Fokus, reduzierte Bewegung |
| `public/assets/css/components.css` | 274 | Karte, Button, Feld, Segment, Hinweis, Badge |
| `public/assets/css/views.css` | 1551 | Gerüst, Leitstand, Kalender, Aufgaben, Notizen, Inbox, Seitenleiste |

`templates/layout.php` baut die Hülle für jede angemeldete Seite: eine Seitenleiste (Arbeitsbereiche, Einstellungen, Schnellzugriff, Hell/Dunkel/Auto, Abmelden) und eine Kopfzeile mit Uhr, Datum und Kalenderwoche. Darunter 900 px wird die Leiste zum Off-Canvas mit Scrim. `public/assets/js/nav.js` merkt das Einklappen in `localStorage` (`ph-nav-collapsed`), `theme.js` setzt das Attribut vor dem ersten Zeichnen. Hell, Dunkel und Auto laufen über `theme.js` und `theme-switch.js`.

### Farben

Heller Grund `#f4f5f7`, Fläche weiß, Tinte `#16181d`. Der Akzent ist dieselbe Tinte, die Schrift darauf weiß. Dunkel: Grund `#111317`, Fläche `#1a1d22`, Akzent fast weiß. Dazu Linkblau, ein Rot für „jetzt“, Gelb/Grün/Rot für Hinweise. Quellfarben: Blau, Orange, Violett, Grün, Türkis, Rosa, Neutral, jeweils mit einer blassen Tönung. Die dunklen Werte stehen zweimal: einmal unter `prefers-color-scheme`, einmal unter `[data-theme="dark"]` (Zeilen 66–94 und 97–124, Quellfarben 144–161 und 163–178).

### Typografie, Abstand, Form

Schrift ist Atkinson Hyperlegible Next, schon lokal, Grundgröße 16 px, `h1` 24 px, `h2` 19 px. Keine eigene Stufenskala. Abstände 4, 8, 12, 16, 24, 32 px (`--space-1` bis `--space-6`). Radius 10 px für Karten, 6 px für Felder und Buttons. Schatten `0 1px 2px` plus `0 4px 16px`, auch im Dunkelmodus, dort nur dunkler. Karten haben zusätzlich einen Haarstrich.

Unter 13 px liegen Quellen-Fakten und die Schnellzugriff-Überschrift (`views.css` Zeile 190 und 1443, `0.6875rem`), „ganztägig“ (Zeile 539), der Warnpunkt im Chip und die Stundenbeschriftung (Zeile 410 und 596, `0.75rem`). Unter 44 px liegen Segment-Knöpfe (`components.css` Zeile 95), `.btn--small` (Zeile 113), Quellen-Chips (`views.css` Zeile 376) und der Einklapp-Knopf der Leiste (Zeile 999).

`prefers-reduced-motion` steht in `base.css` Zeilen 70–75 und setzt `animation` und `transition` praktisch auf null. Es gibt keine eigene Hover-Hebung.

### Komponenten, die es schon gibt

- **Karte** (`.card`): Fläche, Rand, Radius, Schatten, Innenabstand 24 px.
- **Button:** gefüllt (Akzent), Geister, klein, Gefahr, volle Breite. Hover über `brightness`.
- **Feld:** `.input` mindestens 44 px hoch, Radius 6 px.
- **Checkbox:** Formular-Haken in `.check`. Aufgaben haben einen eigenen runden Knopf `.task__check`, 28 px, auf dem Leitstand 44 px, links neben dem Titel.
- **Chip und Segment:** Filter und Kalenderansicht. Chips werden bei Aktivierung zur vollen Akzentfläche.
- **Badge, Notice, Alert:** Statusfarben für Hinweise, nicht für Lebensbereiche.
- **Kalender:** Tag, Woche, 2 Wochen, 4 Wochen, Agenda. Termin mit Tönung und 4 px linker Linie. Detailpanel rechts ab 1100 px, darunter als Blatt (`views.css` ab Zeile 416, `leitstand.js` `renderDetail`).
- **Erfassung:** Textarea „Was geht dir durch den Kopf?“, Knopf „Foto“, Knopf „Sprechen“ (öffnet die Tastatur zum Diktieren). `templates/items/capture_form.php`.
- **Navigation:** Buchstaben in abgerundeten Kästchen (`L`, `C`, `A`, `N`, `I`, `K`, `P`, `B`, `⚿`, `S`). Einziges Linien-Icon ist das Menü-SVG in der Mobil-Leiste (`layout.php` Zeile 51). Eingeklappt trägt `title` die Beschriftung.

Reihenfolge heute: Leitstand, Kalender, Aufgaben, Notizen, Inbox. Einstellungen sind fünf eigene Seiten in derselben Leiste.

### Ansichten heute

| Ansicht | Vorlage | Was sie kann |
| --- | --- | --- |
| Leitstand | `templates/leitstand.php`, `home.js` | Erfassen, Heute, nächste 7 Tage, Inbox-Liste, fällige Aufgaben abhakbar, Schnellzugriff. Ab 900 px zwei gleich breite Spalten, „Heute“ über die volle Breite. Leere Blöcke bleiben mit Platzhaltertext. |
| Kalender | `templates/calendar.php`, `leitstand.js` (772 Zeilen) | Alle fünf Ansichten, Quellen-Chips, Detail, nur lesend. |
| Aufgaben | `templates/tasks/index.php` | Gruppen, Kontextfilter, Wiederholung, Haken links. Keine Priorität. |
| Notizen | `templates/notes/index.php`, `notes/edit.php` | Flache Liste, Suche nur hier, Kontext-Chips, Markdown mit Vorschau. Kein Baum, kein Notizbuch. |
| Inbox | `templates/items/inbox.php` | Karten, Foto, Sortieren als Aufgabe oder Notiz. Kontext und Datum stehen immer im Formular. Löschen mit Bestätigung (`confirm.js`). |
| Einstellungen | `sources`, `planning`, `notify`, `security`, `links` | Eigene Seiten im selben Gerüst. Keine eigene Gestalt im Prototyp. |
| Mobil | `views.css` ab Zeile 1041 | Off-Canvas, keine Tab-Leiste, keine feste Erfassungsleiste am unteren Rand. |

## 2. Abgleich

### a) Design-Tokens

| | Was | Fundstelle |
| --- | --- | --- |
| Vorhanden | Token-Datei, Hell/Dunkel/Auto, dieselbe Schrift, Abstandsskala 4–32 px, Radius und Schatten als Variablen, Quellfarben mit Punkt und Tönung | `tokens.css` |
| Vorhanden | Grundgröße 16 px, Fokusring, tabellarische Ziffern | `base.css` |
| Anpassen | Werte: warmer Grund `#f3efe8` / `#141210`, Fläche `#fffcf8` / `#221f1c`, ein zurückhaltendes Akzentblau statt Tinte als Akzent. Zielwerte in `docs/prototyp/gestaltung/tokens.css` | `tokens.css` Zeilen 24–64 und 66–124 |
| Anpassen | Dunkle Tokens einmal führen. Im Dunkelmodus Schatten aus, feiner Rand und eine hellere Fläche als Ersatz | Doppelung Zeilen 66–94 mit 97–124, Quellfarben 144–178. Prototyp: `--shadow: none` |
| Anpassen | Radien 12 px und 8 px. Eigene Stufen für 13, 16, 17, 20, 28 und 44 px, damit Ansichten nicht mehr magische `rem`-Werte setzen | Prototyp `--radius`, `--text-sm` bis `--display` |
| Anpassen | Schrift unter 13 px auf 13 px heben. Die Stunden im Raster dürfen klein wirken über Gewicht, nicht über eine kleinere Schrift | `views.css` 190, 410, 539, 596, 1443 |
| Neu | Abstand 48 px. Hover-Schatten und Hebung um 1 px, abgeschaltet bei reduzierter Bewegung | Prototyp `--space-7`, `--shadow-hover` |
| Neu | Kontext nur als Punkt, 3-px-Linie oder blasser Chip. Die heutigen Terminblöcke füllen die Tönung über die ganze Fläche | `.ev` in `views.css` Zeile 657, `background: var(--src-tint)` |

Beim Übernehmen die Kontraste neu prüfen: `--muted` auf Fläche und Akzent-Schrift auf `#31486f`. Die genannten Prototyp-Paare sind auf AA angelegt, der Einbau muss es an Button, Chip und Meta-Text belegen.

### b) App-Rahmen

| | Was | Fundstelle |
| --- | --- | --- |
| Vorhanden | Einklappbare Leiste, Zustand pro Gerät, vor dem Zeichnen gesetzt | `nav.js` Zeilen 69–86, `theme.js` Zeilen 13–14, `html[data-nav="collapsed"]` |
| Vorhanden | Off-Canvas unter 900 px, Scrim, Fokusfalle, Wischen | `nav.js`, `views.css` 1041–1124 |
| Vorhanden | Hell/Dunkel/Auto, gemerkt | `theme-switch.js`, Segment in `layout.php` Zeilen 96–100 |
| Vorhanden | Kopfzeile klebt, Uhr, Datum, KW | `.clockbar`, `clock.js`. Das Konzept will diese Zeile behalten (`konzept-neuausrichtung.md`, Abschnitt Leitstand) |
| Anpassen | Aus einer Leiste werden zwei: schmale Icon-Leiste (68 px) und Navigationsspalte (248 px), jede für sich zu. Die eingeklappte Leiste von heute ist die Vorstufe, zeigt aber Buchstaben und mischt Arbeitsbereiche mit den fünf Einstellungsseiten | `.shell` ist `15rem` / `4.25rem`, `views.css` 868–876 |
| Anpassen | Reihenfolge Leitstand, Projekte, Notizen, Aufgaben, Inbox, Kalender. Unten ein Einstieg „Einstellungen“, der die bestehenden fünf Seiten in der Navigationsspalte listet. Kalender steht heute an zweiter Stelle | `layout.php` Zeilen 32–45. Konzept, Abschnitt Navigation |
| Anpassen | Kopfzeile: Pfad, Suche, „Festhalten“, Schalter für die beiden Spalten, Hell/Dunkel. Die Uhr kann in die Kontextspalte wandern, sobald es sie gibt. Auf den heutigen Seiten ist der Pfad der Seitentitel, weil Notizbuch und Abschnitt noch nicht existieren | `.clockbar` |
| Anpassen | Einklappen zweier Spalten merken, weiter in `localStorage`, weiter vor dem ersten Zeichnen. Der Prototyp merkt nur die Sitzung | Schlüssel heute: `ph-nav-collapsed` |
| Neu | Rechte Kontextspalte, 280 px, Mini-Monat und der heutige Tag. Daten dafür hat der Kalender-Cache schon. Das Konzept lehnt eine feste Kalenderspalte ab (siehe Punkt 6) | Prototyp `.context`. Konzept, „Kalender in der neuen Struktur“ |
| Neu | Suche in der Kopfzeile über Notizen, Aufgaben und Inbox. Suche gibt es nur auf der Notizseite, als Formular mit eigenem Knopf | `templates/notes/index.php` Zeilen 22–27 |
| Neu | „Festhalten“ in der Kopfzeile, von jeder Seite. Das Formular liegt heute auf Leitstand und Inbox | `capture_form.php`, `leitstand.php`, `inbox.php` |
| Neu | Zähler an der Inbox. Die Zahl kennt der Leitstand bereits (`inboxCount`), die Leiste zeigt sie nicht | `leitstand.php` Zeile 47 |

Mobil bleibt ohne Tab-Leiste. Das Off-Canvas deckt das Menü ab. Die feste Erfassungsleiste am unteren Rand ist eine eigene, spätere Schicht für den Leitstand und gehört nicht in den ersten Rahmen, sonst liegt sie auch über dem Kalender.

### c) Komponenten

| | Was | Fundstelle |
| --- | --- | --- |
| Vorhanden | Karte mit Fläche, Radius, Schatten | `components.css` `.card` |
| Vorhanden | Aufgabenzeile: Haken links, Titel daneben, direkt abhakbar | `views.css` `.task` ab Zeile 1286. Auf dem Leitstand ist der Haken 44 px |
| Vorhanden | Buttons, Felder, Chips, Badges, Hinweise | `components.css` |
| Vorhanden | Detailpanel mit Schließen, auf schmalem Schirm als Blatt | `calendar.php`, `leitstand.js` `renderDetail` |
| Vorhanden | Erfassung mit Text, Foto und Sprache | `capture_form.php` |
| Anpassen | Karte: Rand im Hellen weg, Schatten weicher und größer, Hebung nur bei Hover und ohne reduzierte Bewegung. Im Dunklen Rand statt Schatten | `.card`, `--shadow` |
| Anpassen | Haken bleibt links. Der Kreis im Prototyp über dem Titel ist ein Fehler der Prototyp-CSS und kein Ziel. Größe auf 44 px auch in der Aufgabenliste, nicht nur auf dem Leitstand | `.task__check` ist 28 px, Zeile 1303 |
| Anpassen | Chips für Kontexte blass, mit Punkt, nicht als volle Farbfläche. Der aktive Filter darf den Akzent behalten | `.chip`, `.swatch__chip` |
| Anpassen | Segment und kleine Buttons auf mindestens 44 px | `components.css` 95 und 113, `views.css` 376 |
| Anpassen | Termin: Fläche der Karte plus 3 px Linie in der Kontextfarbe, dazu der Kurzname der Quelle. Die Tönung über den ganzen Block widerspricht der Regel „Farbe nur als Punkt oder Linie“ und ist zugleich Q-07 | `.ev` Zeile 645 |
| Anpassen | Erfassung: Mikrofon und Kamera als Icon-Knöpfe im Feld. Verhalten von Foto und „Sprechen“ bleibt | `capture_form.php` Zeilen 12–16 |
| Anpassen | Inbox: „Aufgabe“ und „Seite“ mit Icon als Hauptaktion. Kontext, Datum und später Priorität erst über „Mehr“. Löschen mit Rückgängig statt Bestätigungsdialog | `inbox.php` Zeilen 39–56, `confirm.js` |
| Neu | Mini-Monat und schmale Tagesleiste als wiederverwendbare Bausteine. Das Monatsraster der Kalenderseite (`.mgrid`) ist eine volle Ansicht, kein Rand-Widget | `views.css` `.mgrid` |
| Neu | Kurzer Rückgängig-Hinweis. Es gibt Notices, aber keinen Toast mit Widerruf | — |
| Neu | Feste, schlichte Werkzeugleiste des Seiten-Editors. Kommt mit dem Editor, nicht mit dem Rahmen | Konzept, ADR 0013 |

### d) Icons

Heute sind die Navigationszeichen Buchstaben und `⚿` (`layout.php` Zeilen 32–45). `title` erklärt sie nur im eingeklappten Zustand. Q-08 benennt genau das.

**Vorschlag:** Lucide, Linien, 24 px, Strich 1,75. Lizenz geprüft am 2. Dezember 2026 auf [lucide.dev/license](https://lucide.dev/license): ISC, Copyright Lucide Icons and Contributors. Ein Teil der Symbole stammt aus Feather und steht zusätzlich unter MIT (Copyright Cole Bemis), darunter `search`, `calendar`, `check`, `plus`, `x`, `chevron-*`. Beide Hinweise gehören ins Projekt, eine Datei `LICENSES/lucide.txt` mit dem vollständigen Text reicht. Kein Hinweis in der Fußzeile nötig. Kein Abruf von einem CDN: die CSP erlaubt nur `'self'`, und das Projekt lädt keine Fremdskripte.

**Einbindung:** Die SVGs werden ins Repository kopiert, ein Sprite mit `<symbol>` einmal in `layout.php`, Referenzen per `<use href="#…">` im selben Dokument. Kein `style`-Attribut, keine Inline-Skripte. Ein externes Sprite (`<use href="/icons.svg#…">`) ist unter `default-src 'none'` in einzelnen Browsern unzuverlässig. `<img>` scheidet aus, weil die Farbe dann nicht `currentColor` folgt. Die Klasse `.icon` setzt Größe, Strich und `fill: none` in der CSS-Datei.

| Symbol (Lucide-Name) | Einsatz |
| --- | --- |
| `house` | Leitstand |
| `folder` | Projekte, sobald die Seite existiert. Bis dahin kein toter Menüpunkt |
| `book-open` | Notizen |
| `circle-check` | Aufgaben |
| `inbox` | Inbox, mit Zähler daneben |
| `calendar` | Kalender |
| `settings` | Einstellungen, unten |
| `search` | Suche |
| `mic`, `camera` | Erfassung |
| `panel-left`, `panel-right` | Spalten ein- und ausklappen |
| `sun`, `moon` | Hell/Dunkel, neben Auto |
| `plus` | Neu |
| `check` | Aufgabenhaken |
| `chevron-down` | „Heute noch“, „Mehr“ |
| `trash-2` | Löschen |
| `x` | Schließen |

`git-branch` und `list-checks` kommen erst mit Etappe 4 und mit einer Entscheidung zu Checklisten in Seiten. Kein GitHub-Logo. In der Icon-Leiste bleibt das `title`-Attribut, besser ein echter Tooltip aus CSS. Wo das Symbol allein mehrdeutig ist (Einstellungen, Spalten), steht das Wort in der ausgeklappten Spalte.

### e) Ansichten, Abstand zum Prototyp

Grobe Nähe, Optik und vorhandene Funktion zusammen. 100 % wäre der Prototyp auf echten Daten.

| Ansicht | Nähe | Was fehlt für den Prototyp |
| --- | --- | --- |
| Kalender | etwa 70 % | Ruhigere Terminflächen, Kurzname neben der Farbe. Die fünf Ansichten, das Detailpanel und der nur lesende Zugriff stehen. „Notiz zu diesem Termin“ ist eine offene Annahme, kein fehlendes Pflichteil. |
| Aufgaben | etwa 50 % | Priorität gibt es noch nicht. Zeile, Gruppen, Filter und Wiederholung schon. Der Haken sitzt richtig. |
| Einstellungen | etwa 60 %, sobald der Rahmen steht | Die Seiten sind fertig und haben im Prototyp keine eigene Gestalt. Sie erben Tokens, Icons und Hülle. |
| Inbox | etwa 40 % | Hauptentscheidung mit einem Tipp, optionale Felder zurückhaltend, Rückgängig. Inhalt und Foto sind da. |
| Leitstand | etwa 30 % | Erfassen und abhakbare Aufgaben sind da. Die Anordnung ist ein gleichmäßiges Zweispalten-Brett, die 7-Tage-Liste steht noch, leere Blöcke bleiben sichtbar. Countdown, Wiedervorlage, Zuletzt, Code und der gewichtete Aufbau brauchen neue Daten oder die Regeln aus Etappe 3. |
| Notizen | etwa 25 % | Liste, Suche und Markdown. Baum, Abschnitt, Seite, Pfad und Werkzeugleiste sind Etappe 2. |
| Mobil | etwa 35 % | Off-Canvas ohne Tab-Leiste passt zum Konzept. Die untere Erfassungsleiste, „Jetzt“ und „Zuletzt“ als erste Blöcke kommen mit dem neuen Leitstand, nicht mit dem Rahmen allein. |

## 3. Bezug zur Neuausrichtung

### Braucht neue Daten

| Prototyp-Teil | Hängt an | Etappe |
| --- | --- | --- |
| Notizbaum, Pfad „Notizbuch › Abschnitt › Seite“, Werkzeugleiste, „Automatisch gespeichert“ | `notebooks`, `sections`, `pages` | 2 |
| Inbox „Seite“ nach Unsortiert | dieselbe Struktur | 2 |
| Projektliste, „Wo stehe ich?“, „Nächster Schritt“, Status, Priorität, Wiedervorlage, Block „Weiter“ | `projects`, `items.priority`, `items.project_id` | 3 |
| Leitstand-Auswahl, leere Blöcke weg, 7-Tage-Liste weg, „Heute noch“ eine Zeile | PHP-Service aus dem Konzept, Abschnitt „Leitstand: Regeln“ | 3 |
| „Zuletzt“ als Strom aus Seiten | Seiten und `updated_at` | 2 und 3 |
| „Neuer Stand aus dem Repo“, Commits | GitHub-Abruf | 4 |
| Checklisten in Seiten, „Zur Aufgabe machen“ | offene Frage, nicht im Editor-Schema | erst nach Entscheidung |
| „Notiz zu diesem Termin“ | offene Frage, ADR 0008 bleibt lesend | erst nach Entscheidung |

Der Block „Weiter“ steht im Konzept und nicht im Prototyp. Etappe 3 folgt der Regeltabelle. Die Darstellung (Spalte oder Bühne) ordnet dieselben Blöcke nur anders an.

### Geht mit den heutigen Funktionen

- Wärmere Tokens, Radien, Schatten, Dunkelmodus ohne Schatten, Schrift mindestens 13 px, Ziele mindestens 44 px.
- Icon-Leiste aus den heutigen Zielen. „Projekte“ bleibt aus der Leiste, bis Etappe 3 die Seite hat.
- Navigationsspalte mit den heutigen Zielen plus den fünf Einstellungsseiten und dem Schnellzugriff.
- Kopfzeile mit Seitentitel als Pfad, „Festhalten“ über das bestehende Formular, Hell/Dunkel/Auto.
- Suche über heutige Notizen, Aufgaben und Inbox-Titel. Seiten kommen in Etappe 2 dazu, der Ort in der Kopfzeile bleibt.
- Inbox-Zähler aus `inboxCount`.
- Karten, Aufgabenzeile, ruhigere Termine, Icon-Knöpfe an der Erfassung.
- Mini-Monat und heutiger Tag aus dem vorhandenen Termin-Cache. Das ist technisch unabhängig von Etappe 3 und fachlich die Stelle, an der das Konzept widerspricht (Punkt 6).

### Eigene Etappe vor Etappe 2

Ja. Der Weg ist kürzer als ein Neubau, weil Tokens, Hell/Dunkel, Einklappen, Off-Canvas, Karten, Aufgabenhaken, Erfassung und das Kalender-Detail schon da sind. Was fehlt, ist vor allem die Hülle und die Farbstimmung, nicht eine zweite Anwendung.

Diese Gestaltungs-Etappe sollte **vor Etappe 2** fertig sein, damit Notizbücher in der Navigationsspalte entstehen und nicht erst in der Buchstaben-Leiste und danach umziehen. **Neben Etappe 1** ist sie verträglich: die Sicherung zum Herunterladen trifft keine Vorlage. Sie sollte Etappe 1 nicht blockieren.

Sie soll den Leitstand nicht inhaltlich neu bauen. Die Regeln, die Priorität und das Verstecken leerer Blöcke sind Etappe 3 und brauchen Tests. Ein Design-Schritt, der Wiedervorlage oder Projekte andeutet, ohne die Daten zu haben, würde Platzhalter zeigen. Genau das soll der Leitstand nicht tun.

Sinn der Etappe: neuer Rahmen, neue Tokens, Icons und die bestehenden Komponenten auf den bestehenden Seiten. Etappen 2 bis 4 liefern ihre Ansichten dann direkt im neuen Look. Kalender, Aufgaben, Inbox und Einstellungen sind danach täglich benutzbar und sehen schon nach dem Prototyp aus. Der Leitstand sieht ruhiger aus, bleibt aber der heutige Inhalt, bis Etappe 3 die Blöcke tauscht.

## 4. Technische Schulden

| Nr. | Durch die Gestaltungs-Etappe |
| --- | --- |
| Q-02 `views.css`, 1551 Zeilen | Zum Teil. Neue Hülle und neue Bausteine kommen in eigene Dateien (`shell.css`, Ergänzung in `components.css`), `views.css` wächst nicht weiter. Das Zerlegen des Kalenders bleibt ein eigenes Paket und ist für den neuen Look nicht nötig. |
| Q-03 doppelte dunkle Tokens | Ja, im Token-Schritt. Eine Quelle für Dunkel, die zweite nur noch als Verweis oder ganz gelöscht. |
| Q-04 Schrift unter 13 px | Ja, im selben Schritt, an den genannten Zeilen. |
| Q-05 Touch unter 44 px | Ja, bei Segment, Chip, kleinem Button, Einklapp-Knopf und Aufgabenhaken. Die Stundenbeschriftung im Raster ist Text, kein Ziel, und bleibt unter der Zeile. |
| Q-06 reduzierte Bewegung | Weitgehend schon erfüllt (`base.css` 70–75). Neue Hebung und neue Übergänge müssen darüber laufen. `alignCalendar` in `leitstand.js` springt per Skript. Solange der Kalender dabei nicht angefasst wird, bleibt dieser Sprung. Die Etappe führt keine zusätzliche Skript-Animation ein. |
| Q-07 Farbe als einziges Merkmal | Zum Teil, wenn der Termin den Kurznamen der Quelle neben der Linie trägt. Die Chip-Leiste hat den Namen schon. Die Tönung der Blöcke weicht der Linie. |
| Q-08 Buchstaben-Icons | Ja, mit dem Icon-Sprite. `title` bleibt an der geschlossenen Leiste. |
| Q-01, Q-09, Q-10, Q-11, Q-12 | Unberührt. Der Leitstand wird in dieser Etappe nicht in `leitstand.js` weitergebaut. |

## 5. Reihenfolge und Aufwand

Jeder Schritt ist für sich auslieferbar. Die App bleibt nach jedem Schritt der gewohnte Hub, nur weiter in Richtung Prototyp.

| Schritt | Aufwand | Danach sichtbar |
| --- | --- | --- |
| 1. Tokens: warme Werte, ein dunkler Block, Radien 12/8, Schatten nur hell, Schriftstufen, alles unter 13 px auf 13 px, Kontrast geprüft | S | Die ganze App wirkt wärmer und ruhiger, Hell und Dunkel bleiben gleichwertig. Q-03 und Q-04 sind erledigt. |
| 2. Icon-Sprite, Buchstaben in `layout.php` ersetzt, Lizenzdatei | S | Die Leiste ist lesbar, auch eingeklappt. Q-08 ist erledigt. |
| 3. Rahmen: Icon-Leiste, Navigationsspalte, Kopfzeile mit Pfad, „Festhalten“ und Hell/Dunkel/Auto. Beide Spalten merken ihren Zustand. Inbox-Zähler. Suche als Feld, das heutige Notizen, Aufgaben und Inbox-Titel trifft. Keine Kontextspalte in diesem Schritt | M | Jede Seite hat die Hülle des Prototyps. Erfassen geht von überall. |
| 4. Komponenten auf den bestehenden Seiten: schwebende Karten, Termine als Fläche mit Linie und Kurzname, Erfassung mit Mikrofon und Kamera, Inbox mit zwei Hauptaktionen und Rückgängig, Touch-Ziele 44 px. Aufgabenhaken bleibt links | M | Kalender, Inbox und Aufgaben sind dem Prototyp nah. Q-05 erledigt, Q-07 deutlich besser. |
| 5. Kontextspalte mit Mini-Monat und heutigem Tag, nur nach der Entscheidung in Punkt 6. Daten sind der heutige Termin-Cache. Einklappen wird mitgemerkt | M | Der Rand aus dem Prototyp, ohne den Leitstand umzubauen. |
| 6. Inhalt mit den Etappen: Notizbaum in der Spalte (Etappe 2), Leitstand-Blöcke und Projektseite (Etappe 3), Code (Etappe 4), Erfassungsleiste unten auf dem Handy zusammen mit dem neuen Leitstand | in den Etappen | Der Prototyp auf echten Daten. Leere Blöcke bleiben aus. |

Schritte 1 und 2 sind klein und sofort sichtbar. Schritt 3 ist die eigentliche Strecke und der erste, der das Gerüst anfasst. Schritt 4 kann direkt danach, auch seitenweise, solange eine Seite nicht halb alte und halb neue Knöpfe mischt: die Inbox in einem Rutsch, der Kalender in einem Rutsch.

Nicht in diese Folge: Checklisten in Seiten, Notiz an einem Termin, GitHub, Priorität, das Verstecken der 7-Tage-Liste. Das sind fachliche Etappen, keine Farbe.

## 6. Abweichungen und Fragen

Widersprüche und Grenzen, die der Umsetzung im Weg liegen.

1. **Kontextspalte gegen das Konzept.** Der Prototyp zeigt rechts Mini-Monat und den heutigen Tag. Das Konzept sagt, eine feste Seitenspalte mit dem Tagesraster sei nicht vorgesehen, weil sie die Dichte zurückholt (`konzept-neuausrichtung.md`, „Kalender in der neuen Struktur“). Die Kopfzeile mit Uhr, Datum und KW soll auf jeder Seite bleiben. Beides ist angenommen, nicht nur vorgeschlagen. Der Prototyp ersetzt die Uhrzeile durch Pfad, Suche und „Festhalten“ und holt den Tag an den Rand. Technisch ist die Spalte mit dem heutigen Cache machbar. Sie darf kein Wochenraster auf den Leitstand ziehen. Die 7-Tage-Liste entfällt laut Konzept erst in Etappe 3.

2. **Zwei offene Annahmen bleiben draußen.** Checklisten in Seiten und „Notiz zu diesem Termin“ stehen im Prototyp und sind im Konzept offene Fragen. Die Gestaltungs-Etappe baut sie nicht. Der Haken einer Aufgabe bleibt das, was er heute ist.

3. **CSP und Maße.** Kein Inline-Style, kein Inline-Skript, kein CDN. Icons als Sprite im Dokument, Farbe über Klassen. Nichts unter 13 px, Ziele mindestens 44 px. Die Hebung der Karte läuft über `transition` und fällt unter die bestehende Regel für reduzierte Bewegung. Ein Tooltip aus reinem CSS ist möglich. Die Prototyp-Kreise über dem Titel werden nicht nachgebaut.

4. **Lucide.** ISC plus MIT für die Feather-Abkömmlinge. Die Lizenzdatei muss mit den SVG-Dateien ins Projekt. Die Symbole werden kopiert, nicht zur Laufzeit geladen.

5. **Block „Weiter“.** Das Konzept zeigt zuletzt berührte Projekte, die nicht in der Wiedervorlage liegen. Der Prototyp hat diesen Block nicht. Etappe 3 behält ihn, in derselben ruhigen Form wie die anderen Blöcke, und lässt ihn weg, wenn er leer ist.

6. **Variante des Leitstands.** Spalte oder Bühne ist offen. Sie ändert nur die Anordnung derselben Blöcke und wird mit Etappe 3 entschieden. Der Rahmen ist für beide gleich.

### Entscheidungen, die ich brauche

1. Wird die Kontextspalte Teil der Anwendung, und wird der Satz im Konzept dazu geändert? Bis dahin baue ich sie nicht.
2. Wohin mit Uhr, Datum und KW: in die Kontextspalte, als kleine Zeile unter dem Pfad, oder weg?
3. Darf die Suche in Schritt 3 die heutigen Notizen, Aufgaben und Inbox-Titel durchsuchen, oder soll das Feld bis zu den Seiten aus Etappe 2 warten?
4. Bleibt der Schnellzugriff in der Navigationsspalte, auf dem Leitstand, oder an beiden Orten, solange Etappe 3 den Leitstand noch nicht neu schneidet?
5. Welche Leitstand-Anordnung gilt später, Spalte oder Bühne? Das blockiert die Schritte 1 bis 4 nicht.

Die Bezeichnung des Kontexts `projekte` und die Ruheschwelle von 14 Tagen bleiben offen und berühren diese Etappe nicht.
