# Interaktionsdesign, Entwurf

Stand: 2. Dezember 2026. Kein Auftrag, die Anwendung umzubauen. Die klickbaren Seiten liegen unter [prototyp/interaktion/](prototyp/interaktion/index.html).

Grundlage sind [interaktionsdesign-grundlage.md](interaktionsdesign-grundlage.md) und [konzept-neuausrichtung.md](konzept-neuausrichtung.md). Die Inhaltsregeln des Konzepts gelten: was auf dem Leitstand erscheint, in welcher Menge, und dass leere Blöcke fehlen. Die Ausgangsreihenfolge der Blöcke ist eine der drei Varianten, nicht die einzige erlaubte Anordnung.

Der Prototyp steht auf Mittwoch, 2. Dezember 2026, 9:40 Uhr. Die Beispiele sind erfunden. Es kommen keine echten Namen vor.

Ein Schritt ist eine bewusste Handlung: ein Klick, ein Absenden, ein Wechsel des Ziels. Das Formulieren eines Satzes zählt als eine Handlung, nicht jeder Tastenanschlag.

## 1. Analyse der heutigen Anwendung

Geprüft wurden Leitstand, Inbox, Aufgaben, Notizen, Navigation und die Befunde aus [stand-2026-12-02.md](stand-2026-12-02.md), Abschnitt 7. Die sieben Prinzipien stehen in Abschnitt 3 der Grundlage.

| Prinzip | Heute | Stelle |
| --- | --- | --- |
| Situative Relevanz | Teilweise. Der Leitstand wählt heute, sieben Tage, Inbox und fällige Aufgaben. Er gewichtet nicht nach Priorität, und er kennt keine Projekte. Die Sieben-Tage-Liste steht gleichwertig neben dem, was in der nächsten Stunde ansteht. | `templates/leitstand.php`, Karten „Heute“ und „Nächste Termine“ |
| Niedrige Interaktionskosten | Beim Erfassen und beim Abhaken ja. Beim Einsortieren und beim Wiederfinden nein. | Erfassen: `templates/items/capture_form.php` auf dem Leitstand. Einsortieren: `templates/items/inbox.php`, Auswahl plus Absenden. Löschen fragt extra. |
| Kontext erhalten | Schwach. Eine Notiz hat Titel, Text, Kontext und Änderungszeit. Es gibt keinen Satz „Wo stehe ich?“, keinen nächsten Schritt und keinen Weg von der Notiz zu den offenen Aufgaben desselben Vorhabens. | `templates/notes/index.php`, `templates/notes/edit.php` |
| Wiedererkennen | Teilweise. Zuletzt geänderte Notizen stehen oben, Kontexte sind sichtbare Filter, die Aufgabengruppen sind benannt. Funktionen sitzen nicht hinter Gesten. Die Seitenleiste trägt Buchstaben statt einer wiedererkennbaren Form, und eingeklappt bleibt nur das `title`-Attribut. | `templates/layout.php`, `templates/notes/index.php` |
| Direkte Manipulation | Beim Haken auf dem Leitstand ja. Sonst überwiegend Formulare und Seitenwechsel. Eine Notiz einem Zusammenhang zuzuordnen heißt, sie zu öffnen und den Kontext neu zu wählen. | `templates/leitstand.php` ab Zeile 73, `templates/tasks/edit.php` |
| Progressive Komplexität | Gemischt. Der Leitstand ist kürzer als die Kalenderseite. Innerhalb einer Karte wird wenig verdichtet: leere Zustände bleiben als Satz stehen, die Inbox zeigt Einträge und zusätzlich den Link „Inbox öffnen“. Die Notizsuche verlangt einen eigenen Suchknopf. | `templates/leitstand.php`, `templates/notes/index.php` |
| Aufmerksamkeit respektieren | Der Leitstand ist ruhiger als ein Raster. Er verbraucht trotzdem Platz für leere Karten und für sieben Tage, auch wenn der Tag leer ist. Push bleibt außen vor und ist zurückhaltend. Eine zweite Unruhe erzeugt die Schrift unter 13 px und die engen Ziele: das Auge sucht, die Hand trifft knapp. | `public/assets/css/views.css` 0,6875 rem und 0,75 rem, `min-height: 36px` in `components.css` und `views.css`. Befunde Q-04 und Q-05 |

Was trägt und bleiben soll: ein Feld auf der Startseite, Abhaken ohne Dialog, eine gemeinsame Seite für Erfassen und Inbox, der Kalender als eigene Fläche, Hell und Dunkel, die Kopfzeile mit Uhr und Kalenderwoche.

Die Referenz `docs/prototyp/Feinschliff.dc.html` ist feiner als die heutige Oberfläche und unterschreitet dieselben Mindestgrößen (11 px, Ziele um 32 px). Die Prototypen dieses Pakets übernehmen Rhythmus, Haarlinie und Gewichte von dort und halten 13 px sowie 44 px ein.

## 2. Szenarien und der heutige Weg

Die fünf Szenarien stammen aus Phase 2 der Grundlage. Darunter stehen die Schlüsselabläufe aus dem Konzept, soweit sie heute überhaupt einen Weg haben.

| Szenario | Heutiger Weg | Schritte |
| --- | --- | --- |
| 1. Was ist heute wichtig? | Startseite öffnen. Termine des Tages, sieben Tage, Inbox-Anzahl und fällige Aufgaben lesen. Ein Vorhaben, das liegengeblieben ist, erscheint nicht. | 1, dann Überfliegen. Für ein Vorhaben kein Weg |
| 2. Eine Idee sofort festhalten | Auf dem Leitstand ins Feld, schreiben, sichern. Diktat und Foto liegen daneben. Ohne Netz merkt das Gerät den Eintrag vor. | 2 |
| 3. Nach Wochen an einem Projekt weiterarbeiten | Notizen öffnen, suchen oder blättern, eine Notiz öffnen, zurück, Aufgaben öffnen, nach Kontext filtern. Ein Stand in einem Satz existiert nicht. | 6, und der Stand fehlt |
| 4. Eine Aufgabe erledigen, ohne mehrere Bereiche zu öffnen | Liegt sie unter den fälligen auf dem Leitstand, genügt der Haken. Sonst Aufgaben öffnen, die Gruppe finden, den Haken setzen. Die Aufgabe selbst öffnet eine eigene Seite. | 1 oder 3 |
| 5. Etwas wiederfinden, von dem nur Zeit oder Zusammenhang erinnerlich ist | Notizen öffnen, Suchwort eintippen, suchen, öffnen. Die Liste ist nach Änderung sortiert, ein zeitliches Blättern über Aufgaben und Notizen hinweg gibt es nicht. Liegt es in den Aufgaben, beginnt der Weg von vorn. | 4, nur in den Notizen |
| Erfassen, später einsortieren | Inbox öffnen. Kontext und Datum sind sichtbar, aber nicht nötig. „Aufgabe“ oder „Notiz“ absenden. Löschen öffnet eine Rückfrage. | 2, Löschen 3 |
| Wechsel zwischen Notiz und Projekt | Gibt es nicht. Der Kontext ist die einzige Klammer, und er verbindet die Seiten nicht. | — |
| Unterwegs nachschlagen | Menü öffnen, Notizen, Suche. Die installierte App startet auf dem Leitstand, Shortcuts gehen zum Erfassen. | 4 |
| Nächster Schritt ist erledigt | Der Haken erledigt die Aufgabe. Nichts fragt nach einem neuen Satz, weil es den Satz nicht gibt. | 1 |
| Stand aus dem Repo übernehmen | Gibt es nicht. | — |

## 3. Drei Leitstände

Dieselbe Auswahl, drei verschiedene Anordnungen. Keine Farbvarianten einer Karte.

### Variante Satz

Die Ausgangsreihenfolge des Konzepts, gesetzt als Spalte aus Sätzen und Haarlinien, nicht als Kartenraster. Oben das Erfassungsfeld. „Jetzt“ ist der laufende Stand, der nächste Termin und eine Zeile für den Rest des Tages. „Handeln“ sind höchstens die Aufgaben mit Haken. „Wiedervorlage“ zeigt den fälligen Wartenden mit den beiden Sätzen, die späteren Wartenden auf einer Zeile, danach das am längsten ruhende aktive Projekt. „Weiter“, „Zuletzt“, „Eingang“ und „Code“ folgen, wenn sie Inhalt haben.

Ein Aufgabenname öffnet ein Seitenpanel mit Datum, Projekt und „Auf morgen“. Der Haken braucht das Panel nicht. Die Seite wird nicht verlassen.

### Variante Lauf

Ein Tagesfaden von 9 bis 19 Uhr. Termine hängen an ihrer Stunde. Leere Stunden bleiben als leise Zeile stehen, damit der Tag als Verlauf lesbar ist. Aufgaben bekommen keine erfundene Uhrzeit. Sie liegen in einem schmalen Streifen neben dem Faden. Wiedervorlage und der letzte GitHub-Satz stehen unter dem Abend, nicht zwischen den Stunden.

Das ist die ungewöhnliche Variante. Sie macht den Leitstand zum Terminüberblick, ohne das Wochenraster der Kalenderseite nachzubauen.

### Variante Rückkehr

Eine Fläche, ein Vorhaben. Oben drei sichtbare Namen zum Umschalten. In der Fläche stehen „Wo stehe ich?“, ein unmittelbar änderbarer nächster Schritt, die letzte Seite, die offene Aufgabe und der GitHub-Vorschlag als Vergleich. In der Leiste bleiben der heutige Tag auf einer Zeile, die Aufgaben, die nicht zu diesem Vorhaben gehören, die Inbox und die noch nicht fällige Wiedervorlage. Nichts davon fehlt. Es ist nur nicht die Fläche.

## 4. Bedienmuster

Diese Muster gelten über die drei Leitstände hinweg und sind in den weiteren Prototypen zu benutzen.

| Muster | Empfehlung | Wo es im Prototyp liegt |
| --- | --- | --- |
| Seitenpanel statt Seitenwechsel | Für eine kleine Änderung an einer Aufgabe. Der Wiedereinstieg in ein Projekt ist eine eigene Seite, weil er mehr ist als ein Formular. | `satz.html` öffnet das Panel. `projekt.html` ist die Seite |
| Rückgängig statt Rückfrage | Haken, Löschen und Übernehmen zeigen sechs Sekunden lang „Rückgängig“. Eine Rückfrage bleibt für das Löschen eines Notizbuchs und für das Einspielen einer Sicherung. | Leitstände, Inbox, Projekt |
| Sichtbare Ablage | Verschieben einer Seite zeigt die Notizbücher als Liste, nicht als Tastenkürzel und nicht als Pflicht-Drag. Drag bleibt eine spätere Zugabe, kein Voraussetzung. | `notiz.html` |
| Einsortieren mit einem Tipp | „Aufgabe“, „Seite“ und „Löschen“ sind die Handlung. Kontext, Datum und Priorität sind sichtbar und überspringbar. Priorität steht auf normal, bis man sie vor dem Tipp ändert. | `inbox.html` |
| Wiedereinstieg | Die beiden Sätze, die letzte Seite, offene Aufgaben, die letzte Entscheidung, der GitHub-Vergleich. Übernehmen ist ein Tipp und umkehrbar. | `projekt.html` |
| Projektzuordnung | Die Seite liegt im Notizbuch des Projekts. „Verschieben nach …“ ist die Zuordnung. Ein zweites Feld gibt es nicht. | `notiz.html` |

### Antworten auf die offenen Bedienfragen

Getroffen, und im Prototyp so gebaut:

- Ein Tipp „Seite“ legt nach „Unsortiert“. Die Notizbücher sind dabei sichtbar, damit man sie erkennen kann, und sie blockieren den Tipp nicht.
- Nachschlage-Notizbücher und Projekt-Notizbücher stehen in derselben Seitenleiste. Ein Projekt-Notizbuch trägt den leisen Zusatz des Projektnamens. Eine zweite Navigation würde man sich merken müssen.
- „Projekte“ bleibt ein Menüpunkt. Der Leitstand zeigt die fällige Wiederkehr, nicht die ganze Liste.
- Eine Entscheidung ist eine gekennzeichnete Seite. Die Projektseite nennt die jüngste davon mit einem Satz. Keine zweite Liste, die man pflegen müsste.
- Priorität beim Einsortieren ist optional. Das ist schon festgelegt und hier nur noch bedienbar gemacht.
- Zwei Geräte an derselben Seite: ein Satz über dem Text, kein Dialog. „Auf dem anderen Gerät neuer. Neu laden.“ Der eigene Entwurf bleibt stehen, bis man neu lädt.
- Der GitHub-Vorschlag ist ein Vergleich, nicht ein stiller Ersatz. Das entspricht der Regel, dass „Wo stehe ich?“ nur beim Übernehmen wechselt, und es lässt den bisherigen Satz wiedererkennen.
- Auf dem Handy genügen Erfassen, Lesen und der Haken. Die Werkzeugleiste des Editors zeigt fett, Liste und Link. Der Rest liegt unter „Mehr“.
- Diktat bleibt an der Erfassung. Die offene Seite bekommt es nicht in dieser Stufe. Zwei Diktatwege wären dieselbe Funktion an zwei Orten mit verschiedenem Ergebnis.
- Alle acht Blöcke an einem vollen Tag sind zu viel. Die Prototypen lassen leere Blöcke weg. „Zuletzt“ und „Code“ bleiben eine Zeile. Wenn ein Tag trotzdem lang wird, ist das ein Signal, die Ruheschwelle zu prüfen, nicht weitere Kästen zu öffnen.

Offen, und im Prototyp umschaltbar:

- Kontrollkästchen in der Seite. Empfehlung: in dieser Stufe nicht ins Editor-Schema. Ein Haken in der Seite hat keine Fälligkeit, keine Wiederholung und keine Erinnerung. Er ist eine Schreibhilfe. „Zur Aufgabe machen“ ist der eine Schritt, der daraus eine echte Aufgabe erzeugt. Eine Kopplung in beide Richtungen wäre die doppelte Pflege, die das Konzept vermeiden will. `notiz.html` zeigt die Kästen hinter einem Schalter, damit der Unterschied greifbar ist. ADR 0013 bleibt ohne diesen Knoten, bis diese Frage entschieden ist.

Weiter offen, ohne Prototyp-Schalter:

- Die neue Bezeichnung des Kontexts `projekte`. Die Regel umbenennen oder entfernen steht im Konzept. Ein Name lag nicht vor.
- Die Ruheschwelle von 14 Tagen. Sie ist der Vorschlag, keine bestätigte Zahl.

## 5. Vergleich

Bewertet wird das, was die Prototypen tun, gegen Abschnitt 8 der Grundlage.

| Kriterium | Satz | Lauf | Rückkehr |
| --- | --- | --- | --- |
| Erfassen | 2. Feld oben | 2. Feld oben, neben dem Faden leichter zu übersehen | 2. Feld in der Leiste, nicht in der Fläche |
| Schritte, Szenario 1 | 1 | 1, Wiedervorlage erst nach dem Abend | 1 plus Umschalten, wenn das wichtige Vorhaben nicht den Fokus hat |
| Schritte, Szenario 3 | 1, dann die Projektseite | 1, nach dem Scrollen | 0 oder 1. Die Fläche ist schon der Wiedereinstieg |
| Schritte, Szenario 4 | 1 | 1 | 1 |
| Schritte, Szenario 5 | 1 über „Zuletzt“, sonst 3 | 1, die Zeile liegt unter dem Faden | 1 nur im Fokusprojekt, sonst 3 |
| Auf Anhieb relevant | Heute, fällige Handlung und fällige Wiedervorlage stehen ohne Umschalten | Der Tag ja, das liegengelassene Vorhaben erst unten | Ein Vorhaben ja, der Tag nur als Zeile |
| Wiedereinstieg ohne Suche | Die zwei Sätze stehen auf der Zeile, die Tiefe auf der nächsten Seite | Dieselben Sätze, weiter unten | Am stärksten, wenn das Vorhaben schon fokussiert ist |
| Zusammenhänge | Projektname an der Aufgabe, Seite unter „Zuletzt“ mit Notizbuch | Termin und Aufgabe stehen nebeneinander, die Seite wirkt angehängt | Am dichtesten innerhalb eines Projekts, dünn darüber hinaus |
| Überlastung | Gering, solange leere Blöcke fehlen. Ein voller Tag wird lang, bleibt aber eine Spalte | Die leeren Stunden sind Ruhe und zugleich Höhe. Der Faden verlangt mehr Augenbewegung als die Termine Inhalt haben | Gering auf der Fläche, die Leiste darf nicht zur zweiten Startseite wachsen |
| Unregelmäßige Nutzung | Die Wiedervorlage holt das ruhende Projekt nach vorn | Dieselbe Zeile, unter einem langen Tag | Nur das fokussierte Projekt meldet sich von selbst. Die anderen warten auf den Schalter |
| Angenehm und konsistent | Eine Spalte, eine Geste für den Haken, Panel nur bei Bedarf | Zwei Ordnungen auf einer Seite: Uhrzeit und alles andere | Sehr ruhig, und ein anderer Rhythmus als Notizbuch und Inbox |

### Empfehlung

Zuerst **Satz** bauen. Die Projektseite aus dem Prototyp gehört dazu, nicht erst in eine spätere Runde.

Begründung aus der Grundlage:

- Calm Technology (Abschnitt 2.1): Aufmerksamkeit lenken heißt, leere Stunden und leere Kästen wegzulassen. Satz tut das. Lauf lässt jede Stunde stehen. Das ist ehrlich als Tagesbild und teuer als Dauer-Tab.
- Dashboard-Muster nach Bach (Abschnitt 2.2): der Leitstand ist eine kuratierte Auswahl, keine Kopie der Module, und Verschiedenes darf verschieden aussehen. In Satz ist der Tag eine Zeile, die Handlung ein Haken, die Wiedervorlage ein Satzpaar. Das sind drei Darstellungen, ohne ein zweites Kalenderraster.
- Wiedereinstieg nach Czerwinski und Trafton (Abschnitt 2.3): die Vorbereitung auf das Weiterarbeiten sind die beiden Sätze, sichtbar bevor man die Seite öffnet. Die eigentliche Orientierung, letzte Seite, Entscheidung, Vorschlag, liegt einen Schritt weiter. Rückkehr zieht diese Tiefe auf die Startseite und verdeckt damit den Tag, den der Leitstand als Dauer-Tab tragen soll.
- Wiederfinden (Abschnitt 2.4) und Wiedererkennen (Abschnitt 2.5): „Zuletzt“ plus die Notizbuchleiste. Rückkehr kann das nur für ein Vorhaben.
- Direkte Manipulation (Abschnitt 2.6): der Haken, der eine Tipp in der Inbox, das Verschieben über eine sichtbare Liste, Rückgängig statt Rückfrage.
- Progressive Disclosure (Abschnitt 2.7): Zeile aufklappen, Panel für die kleine Änderung, eigene Seite für den Wiedereinstieg.

Lauf lohnt den Blick, weil er den Terminüberblick am ernstesten nimmt. Er sollte nicht der Dauer-Tab werden. Er gerät in die Rolle der Kalenderseite, die ADR 0008 gerade getrennt hat, und er legt die Wiedervorlage unter den Abend. Rückkehr sollte die Gestalt der Projektseite prägen, nicht die der Startseite. Ein ruhendes Projekt ist nicht automatisch das Thema des Morgens. Das steht so in Abschnitt 4.3 der Grundlage.

### Technisch fest, gestalterisch frei

Technisch notwendig, weil Konzept, ADR oder Architektur es verlangen:

- Dieselbe Auswahl und dieselben Grenzen in allen drei Varianten. Der PHP-Service liefert sie. Die Seite ordnet nur an.
- Heute bleibt auf dem Leitstand, einschließlich der aufklappbaren Restzeile. Wartende Projekte bleiben sichtbar.
- Kein Wochenraster und keine freie Leinwand auf dem Leitstand.
- Keine Inline-Skripte und keine Inline-Styles. Der Prototyp hält das ein: eine CSS-Datei, ein Modul, Klassen statt `style`.
- Haken, Panel, Vergleich und Verschieben kommen ohne Bibliothek aus.
- Kontrollkästchen im Text sind nicht im angenommenen Editor-Schema.
- Aus einem Termin wird keine Aufgabe. Der Prototyp bietet diese Aktion nicht an.
- Priorität ist kein Pflichtfeld.

Gestalterische Entscheidung, änderbar nach dem Durchspielen:

- Satz als erste Bauform, Rückkehr als Form der Projektseite, Lauf als verworfene Startseite.
- Haarlinie und Gewicht statt Karten. Die Referenz ist Feinschliff, die Mindestgrößen sind die des Projektplans.
- Panel nur für die Aufgabe, nicht für die Seite und nicht für das Projekt.
- Rückgängig für sechs Sekunden, ohne einen allgemeinen Undo-Stapel.
- Dieselbe Seitenleiste für beide Notizbucharten.
- Diktat nur an der Erfassung.
- „Mehr“ auf dem Handy statt der vollen Werkzeugleiste.

## 6. Was noch offen ist

- Die Bezeichnung des Kontexts `projekte`.
- Die Ruheschwelle, Vorschlag 14 Tage.
- Ob Kontrollkästchen in der Seite nach dem Durchspielen doch ins Schema sollen. Die Empfehlung ist nein.
- Ob Lauf nach ein paar Tagen als zweite Ansicht des Leitstands gewünscht wird oder ob der Kalender den Tag ausreichend trägt. Die Empfehlung ist, ihn nicht zu bauen, bevor Satz einige Wochen gelaufen ist.
