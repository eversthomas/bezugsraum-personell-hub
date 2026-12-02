# ADR 0015: Der Leitstand wählt regelbasiert aus

Status: angenommen. Ergänzt [ADR 0008](0008-trennung-kalender-leitstand.md). Der Kalender bleibt eine eigene Seite. Der Leitstand bleibt der Dauer-Tab für den Terminüberblick des heutigen Tages.

## Kontext

Der Leitstand ist heute eine kurze Liste: Termine des Tages, sieben Tage, Inbox-Anzahl, fällige Aufgaben, Schnellzugriff. In der Neuausrichtung ist er der Einstieg. Er soll das gerade Relevante zeigen: den nächsten Termin, Aufgaben mit Handlungsbedarf, zuletzt bearbeitete Seiten, Projektstände, ruhende Projekte, neue Inbox-Einträge, neue GitHub-Aktivität. Eine KI trifft diese Auswahl in dieser Stufe nicht. Ein Kalenderraster auf dem Leitstand widerspricht ADR 0008.

Freie Zeit, Übergänge und Horizont waren Kandidaten und sind nicht gebaut. Sie sind zurückgestellt, nicht gestrichen. Die Entscheidung fällt nach den ersten Wochen mit dem neuen Leitstand. „Zeit reservieren“ deckt freie Fenster bereits ab.

## Entscheidung

Ein PHP-Service wählt die Blöcke. Leere Blöcke fehlen. Die Ausgangsanordnung ist: Jetzt, Handeln, Wiedervorlage, Weiter, Zuletzt, Eingang, Code, Schnellzugriff. Diese Reihenfolge ist eine Darstellungsvariante. Die Auswahl, die Grenzen und die Schwellen sind fest. Eine andere Anordnung darf dieselben Blöcke anders setzen und darf die Auswahl nicht erweitern. Die einstellbaren Werte liegen in `settings`: Ruheschwelle, Aufgabengrenze, Terminhorizont, GitHub-Block ein oder aus. Vorschlag sind 14 Tage, 8 Aufgaben, 36 Stunden, Block an. Die 14 Tage für ruhende aktive Projekte sind nicht eigens bestätigt.

„Jetzt“ zeigt den laufenden Termin, den nächsten im Horizont und die übrigen Termine des heutigen Tages auf einer aufklappbaren Zeile aus Uhrzeit und Titel. Aus Terminen werden keine Aufgaben. Die Wiedervorlage sortiert nach Alter, nicht nach Priorität. Priorität sortiert „Handeln“. Ein Projekt im Status „wartet“ bleibt sichtbar: ab `review_on` mit den beiden Sätzen, davor auf einer kompakten Zeile. Die Obergrenze drei gilt für ruhende aktive Projekte, nicht für wartende.

Freie Zeit, Übergänge und Horizont werden in dieser Richtung nicht gebaut, bis die zurückgestellte Entscheidung fällt. Der globale Abruf-Knopf und die fehlenden Vormerkungen in der 2- und 4-Wochen-Ansicht bleiben kleine Kalenderarbeiten und sind keine Leitstand-Blöcke.

Die Regeln liegen in PHP und werden mit PHPUnit geprüft. `leitstand.js` nimmt die neuen Blöcke nicht auf.

## Folgen

Der heutige Tag bleibt auf dem Leitstand. Andere Tage und das Raster liegen auf der Kalenderseite. Der Leitstand ist absichtlich unvollständig. Schwellen, die jemand hochsetzt, können ihn wieder zur Liste machen. Die fest eingebaute Obergrenze je Block bleibt.
