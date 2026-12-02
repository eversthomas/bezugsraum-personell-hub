# ADR 0012: Ein Projekt besitzt ein Heimat-Notizbuch

Status: angenommen.

## Kontext

Zusammenhänge zwischen Notizen, Aufgaben und Entscheidungen sollen sichtbar sein, ohne eine zweite Ablage. Zur Wahl stand, das Notizbuch selbst zum Projekt zu machen, den Abschnitt zum Projekt zu machen, oder ein eigenes Projekt neben die Notizbücher zu stellen. Nachschlage-Notizbücher sind keine Vorhaben. Ein Vorhaben braucht mehrere Register. Das Kriterium ist wenig Pflege.

Aufgaben haben heute Gruppen, Kontext und Wiederholung, und keine Priorität. AP 9 im Umsetzungskonzept sah eine Projekttabelle und `items.project_id` vor, ohne Notizbücher.

## Entscheidung

Ein Projekt ist ein eigener Datensatz: Titel, Kontext, Status (`active`, `waiting`, `paused`, `done`, `archived`), Priorität in drei Stufen, „Wo stehe ich?“, „Nächster Schritt“, optionale Verknüpfung auf eine Aufgabe, Wiedervorlagedatum, Zeitpunkt der letzten Bearbeitung. Der Status „wartet“ lässt sich nur zusammen mit `review_on` speichern. Das Datum ist mit heute plus 14 Tagen vorausgefüllt, in Europe/Berlin, und änderbar.

Das Projekt besitzt genau ein Notizbuch. Seiten in diesem Notizbuch gehören zum Projekt. Nachschlage-Notizbücher haben keins. Löst man die Bindung, bleiben die Seiten im Notizbuch.

Aufgaben bleiben Aufgaben. `items.project_id` ist optional. Anlegen aus dem Projekt setzt den Bezug. Eine Entscheidung ist eine Seite mit `kind = decision`, keine eigene Tabelle.

Aus einem Termin entsteht keine Aufgabe. „Wo stehe ich?“ wird von einem GitHub-Vorschlag nur ersetzt, wenn das ausdrücklich übernommen wird.

Priorität gilt für Aufgaben und Projekte. Bestehende Aufgaben starten als normal. In den Aufgabengruppen sortiert die Priorität vor dem Datum. Beim Einsortieren aus der Inbox ist die Priorität wählbar, Standard normal, nie Pflicht.

## Folgen

Einsortieren einer Seite ist ein Verschieben zwischen Notizbüchern. Ein Projekt im Status „wartet“ bleibt auf dem Leitstand sichtbar, vor dem Datum als kompakte Zeile, ab dem Datum mit den beiden Sätzen. Der Kontextschlüssel `projekte` wird kein Vorhaben. Seine sichtbare Bezeichnung wird geändert, sobald der Name festliegt. Ist der Kontext in den eigenen Daten ungenutzt, wird die Zeile entfernt und der Planungs-Standard auf den Kontext Arbeit gelegt.
