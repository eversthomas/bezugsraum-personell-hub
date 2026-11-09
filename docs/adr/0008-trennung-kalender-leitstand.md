# ADR 0008: Trennung von Kalender und Leitstand

## Kontext

Der Leitstand war die Kalenderansicht. Mit mehreren Quellen wird das Raster eng, und Erfassen lag auf derselben Seite wie das Wochenraster.

## Entscheidung

Der Kalender ist eine eigene Seite mit voller Fläche. Die Ansichten sind Tag auf allen Geräten, Woche mit Stundenachse, 2 Wochen und 4 Wochen als Raster ohne Stundenachse auf Desktop und Tablet, und die Agenda auf allen Geräten. Auf dem Handy ist die Agenda die Standardansicht, Tag bleibt wählbar. Woche, 2 Wochen und 4 Wochen bleiben dort aus.

Der Leitstand ist der Überblick und der Dauer-Tab, auch auf dem Handy: Erfassen, Heute, nächste Termine, wartende Inbox, fällige Aufgaben und Schnellzugriff. Kein Wochenraster. Datum, Uhrzeit und Kalenderwoche stehen in der Kopfzeile jeder angemeldeten Seite. Die Kalenderseite öffnet man bei Bedarf über denselben Menüpunkt, auf dem Handy im Off-Canvas. Eine untere Tab-Leiste gibt es nicht.

Erfassen und Inbox sind eine Seite: oben festhalten, darunter einsortieren oder löschen. Der bisherige Pfad zeigt dieselbe Seite. „Horizont“ ist ein Kandidat für den Leitstand, keine Pflichtansicht.

## Folgen

Das Erfassungsfeld liegt auf dem Leitstand und auf der gemeinsamen Seite, nicht auf der Kalenderseite. Vorgemerkte Blöcke erscheinen auf der Kalenderseite. Die gewählte Kalenderansicht wird pro Gerät gemerkt. Liegt auf dem Handy eine Wochenansicht, öffnet sich die Agenda.
