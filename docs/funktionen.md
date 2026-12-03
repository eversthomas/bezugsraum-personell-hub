# Funktionen

Was Personal Hub heute kann, aus Sicht der Bedienung. Stand: 2. Dezember 2026. Grundlage, um neue Ideen daneben zu legen. Technische Details stehen in [stand-2026-12-02.md](stand-2026-12-02.md).

Eine Installation, eine Person. Ohne Anmeldung gibt es die Login-Seite und, solange die Einrichtung fehlt, den Installer.

## Leitstand

Startseite `/`, auch nach dem Öffnen der installierten App.

Oben ein Feld „Was geht dir durch den Kopf?“ mit Speichern, Diktat und Foto. Darunter Karten: Heute (Termine des Tages), Nächste Termine (sieben Tage), Inbox mit Anzahl und Sprung zur Inbox, fällige Aufgaben zum Abhaken, Schnellzugriff. Es gibt kein Kalenderraster.

In der Kopfzeile jeder angemeldeten Seite stehen Uhrzeit, Datum und Kalenderwoche. Die Angaben laufen mit, ohne die Seite neu zu laden. Termine, Inbox und Aufgaben der Startseite aktualisieren sich alle fünf Minuten. Text im Erfassungsfeld bleibt dabei stehen.

## Kalender

Eigene Seite unter „Kalender“ (`/kalender`), mit der Fläche der Seite.

Ansichten: Tag, Woche, 2 Wochen, 4 Wochen, Agenda. Die Wahl bleibt auf dem Gerät gespeichert. Tag und Woche haben eine Stundenachse, eine Jetzt-Linie und springen ungefähr eine Stunde vor der aktuellen Zeit. 2 Wochen und 4 Wochen sind ein Raster ohne Stundenachse. Die 2-Wochen-Zellen sind höher. Die Agenda listet 14 Tage, mit „Heute“, „Morgen“, Uhrzeit oder „ganztägig“ und dem Namen der Quelle. Auf schmalen Bildschirmen bleiben Tag und Agenda, die Agenda ist dort der Anfang.

Blättern und „Heute“. Quellen lassen sich ein- und ausblenden, die Auswahl bleibt gespeichert. Ein Tipp öffnet das Detail: ab einer Breite von 1100 px daneben, darunter als Blatt von unten. Ein Fehler beim Abruf erscheint als Hinweis, die letzten Termine bleiben sichtbar.

Einschränkung: Vorgemerkte Blöcke aus „Zeit reservieren“ erscheinen in Tag, Woche und Agenda, nicht in der 2- und 4-Wochen-Ansicht. Freie Zeit, Übergänge und Horizont gibt es nicht.

## Quellen

Unter Einstellungen, „Kalenderquellen“.

Eine Quelle hat Name, Kontext, Farbe, ICS-Adresse und ein Abrufintervall von 15, 30 oder 60 Minuten. Die Adresse wird beim Eingeben verdeckt gespeichert. Angezeigt wird danach nur der Servername. Jede Quelle lässt sich testen, pausieren, fortsetzen, im Link ersetzen, entfernen und einzeln sofort abrufen. Je Quelle ein Hinweis vor Terminen: aus, oder 5, 10, 15, 30 oder 60 Minuten vorher.

Der Minuten-Cron holt nur Quellen, deren Intervall abgelaufen ist. Ein Knopf für alle Quellen auf dem Leitstand oder im Kalender fehlt.

## Erfassen und Inbox

Eine Seite, erreichbar als „Inbox“ und über `/erfassen`. Dieselbe Erfassung liegt auf dem Leitstand.

Oben Text, „Sprechen“ (Diktat der Tastatur) und Foto. Darunter die wartenden Einträge: als Aufgabe oder Notiz einsortieren, oder löschen. Geteilte Inhalte aus anderen Apps landen über das Share-Target auf dieser Seite.

Ohne Netz bleibt der Eintrag auf dem Gerät und geht beim nächsten Öffnen, bei „online“ oder nach einer Minute los. Dieselbe Kennung wird auf dem Server nur einmal gespeichert.

## Aufgaben

Seite „Aufgaben“.

Gruppen: Überfällig, Heute, Demnächst (7 Tage), Später, Ohne Datum. Filter nach Kontext. Anlegen, bearbeiten, abhaken, wieder öffnen, löschen. Wiederholung täglich, wöchentlich an einem Wochentag oder monatlich an einem Tag. Ein Haken rückt eine wiederkehrende Aufgabe auf den nächsten Termin. „Heute“ gilt in Europe/Berlin. Von der Aufgabe aus lässt sich Zeit reservieren.

Einschränkung: keine Priorität.

## Notizen

Seite „Notizen“.

Text in Markdown, mit Vorschau. Kontext, optionales Foto, Suche über Titel und Text. Anlegen, bearbeiten, löschen. Von der Notiz aus lässt sich Zeit reservieren.

## Fotos

Über „Foto“ in der Erfassung, und an Notizen sowie Inbox-Einträgen.

Die Aufnahme kommt von der Kamera oder aus der Galerie. Das Bild wird im Browser verkleinert und auf dem Server neu als JPEG gespeichert, längste Seite 1600 px. Ausgeliefert wird es nur nach dem Login, unter `/media/…`. Beim Löschen des Eintrags verschwindet die Datei mit.

## Schnellzugriff

Pflege unter Einstellungen, „Schnellzugriff pflegen“. Anzeige in der Seitenleiste und im mobilen Menü, zusätzlich als Karte auf dem Leitstand.

Bezeichnung, https-Adresse, optionaler Kontext, Reihenfolge. Das Symbol ist der Anfangsbuchstabe in der Farbe des Kontexts. Der Link öffnet einen neuen Tab.

Einschränkung: keine Verknüpfung mit einer Kalenderquelle.

## Erinnerungen

Unter Einstellungen, „Benachrichtigungen“, je Browser bzw. installierter App.

Aktivieren, Testnachricht, Ausschalten, Gerät aus der Liste entfernen. Aufgaben erinnern am Fälligkeitstag um 8:00 Uhr, einmal. Wiederkehrende Aufgaben erinnern beim nächsten Termin wieder. Terminerinnerungen hängen an der einzelnen Kalenderquelle. Der Versand läuft über den Minuten-Cron. Zusätzlich startet ein angemeldeter Seitenaufruf dieselben Aufträge, frühestens alle fünf Minuten und erst nach der Antwort. Pünktlich sind Push und Abruf nur mit dem echten Cron. Unter „Sicherheit“ steht der letzte Lauf und, ob dieser Server den Nachlauf überhaupt kann.

## Zeit reservieren

An Aufgaben und Notizen, Seite „Zeit reservieren“.

Dauer 30 bis 180 Minuten. Vorschläge für die nächsten sieben Tage aus den freien Fenstern aller aktiven Kalender, innerhalb der Arbeitszeit. Titel und Zielkalender lassen sich je Vorschlag ändern. Übernehmen öffnet Outlook im Web oder Google Kalender mit ausgefülltem Formular, oder lädt eine `.ics`-Datei. Gespeichert wird im Zielkonto. Personal Hub schreibt in keinen Kalender.

Der Block erscheint gestrichelt, bis ein Termin mit derselben Anfangs- und Endzeit im Abruf auftaucht. Ohne Treffer verfällt er nach einem Tag. In der 2- und 4-Wochen-Ansicht fehlt die gestrichelte Darstellung.

Einstellungen unter „Planung“: Arbeitstage, Beginn, Ende, Puffer, Standardtitel, Zielkalender je Kontext.

## Einstellungen und Sicherheit

Anmeldung in zwei Schritten: Passwort, dann Code aus der Authenticator-App. Dasselbe Feld nimmt auch einen Wiederherstellungscode (zwei Vierergruppen). Jeder Code gilt einmal. Nach fünf Fehlversuchen sperrt die Anmeldung für 15 Minuten, auch bei falschem Zurücksetzen. „Gerät merken“ gilt 30 Tage.

Unter „Sicherheit“: Passwort ändern (mindestens 12 Zeichen), gemerkte Geräte einzeln oder alle entfernen, letzter Lauf der Hintergrundaufgaben, Cron-Zugang neu erzeugen, Wiederherstellungscodes. Die neuen Cron-Angaben erscheinen einmal. „Codes erzeugen“ zeigt zehn Codes. Sie ersetzen die alten erst nach „Ich habe die Codes gesichert“. „Überspringen – im Notfall nutze ich den Datei-Reset“ speichert keine Codes. Darstellung Hell, Dunkel oder Auto sitzt unten in der Seitenleiste und gilt für dieses Gerät. Abmelden beendet die Sitzung.

Der Leitstand weist auf wenige Codes nur hin, wenn überhaupt welche erzeugt wurden und weniger als drei übrig sind. Ein verbrauchter Wiederherstellungscode führt nach der Anmeldung zur Sicherheit und bietet an, den Authenticator neu einzurichten. Der bisherige gilt, bis der neue bestätigt ist. Genannt werden Google Authenticator, Microsoft Authenticator, 2FAS und Bitwarden, mit dem Tipp, Synchronisierung oder Sicherung einzuschalten.

Die Seitenleiste gibt es ab etwa 900 px, einklappbar. Darunter dasselbe Menü als Off-Canvas.

## Installation und Update

Solange keine Konfiguration existiert, führt der erste Aufruf durch den Browser: Systemprüfung, Datenbank auf diesem Server, Benutzer mit Passwort und TOTP. Wiederherstellungscodes sind auf dieser Seite freiwillig. Der Benutzer entsteht erst nach einem gültigen Code. Danach ist der Installer nicht mehr erreichbar. Den Minuten-Cron legt man nach der Anmeldung unter „Sicherheit“ an.

Stehen nach einem Update Datenbankänderungen aus, sehen angemeldete Personen nur „Datenbank aktualisieren“. Der Cron arbeitet in der Zeit nicht. Abgemeldete Besucher sehen davon nichts.

## Export

`/export.json`, nur nach Anmeldung. Enthält die Einträge (Inbox, Aufgaben, Notizen). Kalenderquellen und Schnellzugriff sind nicht dabei.

## PWA und Mobil

Installierbar über das Manifest. Start ist der Leitstand. Shortcuts „Erfassen“ und „Inbox“. Share-Target nimmt Titel, Text und URL entgegen. Ohne Netz zeigt der Service Worker die Offline-Seite. Authentifizierte Seiten werden nicht zwischengespeichert. Die Offline-Erfassung liegt im Seitenspeicher, nicht im Service Worker.

Auf dem Handy gibt es keine untere Tab-Leiste. Navigation läuft über das Menü.

## Bewusst nicht enthalten

- Schreibender Zugriff auf fremde Kalender. Anlegen läuft über die vorausgefüllten Links.
- Passkey.
- Projekte und Priorität an Aufgaben oder Notizen.
- Jahresübersicht und ein Mini-Monat zum Blättern.
- Ebenen „Freie Zeit“, „Übergänge“ und „Horizont“.
- Ein globaler Knopf „Jetzt aktualisieren“ für alle Quellen.
- „In Outlook öffnen“ direkt aus dem Termindetail.
- E-Mail, Mehrbenutzer, KI.
