# Interaktionsdesign-Konzept für den Personal Hub
## Forschungsbasierte Gestaltungsgrundlage für die Weiterentwicklung

**Stand: Dezember 2026**

## 1. Zielsetzung

Der Personal Hub soll sich zu einem persönlichen Organisationssystem entwickeln, das Notizen, Aufgaben, Projekte und Kalender miteinander verbindet.

Das Besondere soll nicht allein der Funktionsumfang sein, sondern die Art, wie Menschen mit diesen Informationen arbeiten.

Zwei Bereiche stehen dabei im Mittelpunkt:

1. **Das Dashboard als intelligenter Leitstand:** Es zeigt die aktuell relevanten Informationen aus den verschiedenen Bereichen und unterstützt die Orientierung.
2. **Das Interaktionsdesign:** Die Bedienung soll unmittelbar, angenehm, intuitiv und möglichst aufwandsarm sein.

Ziel ist keine möglichst originelle Benutzeroberfläche. Ziel ist eine Software, die man gerne benutzt, weil sie sich selbstverständlich anfühlt und die eigene Arbeit tatsächlich erleichtert.

---

## 2. Erkenntnisse aus der Forschung

### 2.1 Calm Technology – Aufmerksamkeit respektieren

Calm Technology (Amber Case, aufbauend auf Mark Weisers Arbeiten) beschreibt Technologien, die Menschen informieren, ohne permanent ihre Aufmerksamkeit zu beanspruchen.

Übertragung auf den Personal Hub:

- Nicht alle offenen Aufgaben müssen ständig sichtbar sein.
- Informationen sollten nach ihrer aktuellen Relevanz gewichtet werden.
- Hinweise und Benachrichtigungen müssen zurückhaltend eingesetzt werden.
- Die Oberfläche soll Orientierung geben, ohne zusätzliche Unruhe zu erzeugen.
- Das System muss auch dann sinnvoll nutzbar bleiben, wenn automatische Funktionen ausfallen.

**Gestaltungsprinzip:** Die Software soll Aufmerksamkeit lenken, nicht Aufmerksamkeit verbrauchen.

Quelle: [Principles of Calm Technology](https://principles.design/examples/principles-of-calm-technology)

### 2.2 Dashboard Design Patterns – Überblick und Vertiefung

Bach et al. (2023) untersuchten systematisch 144 Dashboards und entwickelten daraus acht Gruppen von Gestaltungsmustern.

Die Arbeit zeigt, dass Dashboards nicht einfach Sammlungen von Kennzahlen oder Informationskarten sind. Sie müssen Informationen auswählen, verdichten und in eine verständliche Beziehung setzen.

Übertragung:

- Das Dashboard ist keine Kopie der einzelnen Module.
- Es zeigt eine kuratierte Auswahl relevanter Informationen.
- Informationen werden zunächst kompakt dargestellt.
- Bei Bedarf kann direkt in die jeweilige Detailansicht gewechselt werden.
- Verschiedene Informationsarten benötigen unterschiedliche Darstellungsformen.

**Gestaltungsprinzip:** Das Dashboard zeigt nicht alles, was vorhanden ist, sondern das, was für die aktuelle Orientierung wichtig ist.

Quelle: [Bach et al. – Dashboard Design Patterns (2023)](https://doi.org/10.1109/TVCG.2022.3209448)

### 2.3 Task Switching und Wiedereinstieg

Czerwinski, Horvitz und Wilhite (2004) untersuchten, wie Wissensarbeiter zwischen verschiedenen Aufgaben und Projekten wechseln.

Eine wichtige Erkenntnis: Der Wiedereinstieg in komplexe, längerfristige Projekte wird durch herkömmliche Software nur unzureichend unterstützt.

Trafton et al. (2003) untersuchten, wie Menschen sich auf die Wiederaufnahme unterbrochener Aufgaben vorbereiten. Kontextinformationen und eine kurze gedankliche Vorbereitung können den Wiedereinstieg erleichtern.

Übertragung:

- Projekte sollten ihren letzten Bearbeitungsstand sichtbar machen.
- Letzte Entscheidungen und offene Fragen sollten schnell auffindbar sein.
- Der Nutzer sollte nicht erst verschiedene Notizen und Aufgaben durchsuchen müssen.
- Ein Projekt sollte beim Öffnen eine verständliche Orientierung bieten.

**Gestaltungsprinzip:** Der Personal Hub unterstützt nicht nur die Organisation von Aufgaben, sondern auch den gedanklichen Wiedereinstieg in Vorhaben.

Quellen:
- [Czerwinski et al. – A Diary Study of Task Switching and Interruptions (2004)](https://www.microsoft.com/en-us/research/publication/a-diary-study-of-task-switching-and-interruptions/)
- [Trafton et al. – Preparing to Resume an Interrupted Task (2003)](https://doi.org/10.1016/S1071-5819(03)00023-5)

### 2.4 Personal Information Management – Informationen wiederfinden

Die Forschung zum Personal Information Management (PIM) beschäftigt sich damit, wie Menschen persönliche Informationen erfassen, organisieren, aufbewahren und wiederfinden.

Ein wichtiger Aspekt: Menschen suchen Informationen nicht ausschließlich über Suchbegriffe. Sie orientieren sich auch an zeitlichen Zusammenhängen, bekannten Ablageorten und visuellen Wiedererkennungsmerkmalen.

Übertragung:

- Eine chronologische Übersicht der letzten Einträge ist sinnvoll.
- Notizbücher und Register bieten eine vertraute räumliche Orientierung.
- Suche und Navigation sollten sich ergänzen.
- Kontext und Entstehungszeit einer Information sollten erhalten bleiben.
- Die Ablage darf nicht zur Voraussetzung für eine schnelle Erfassung werden.

**Gestaltungsprinzip:** Informationen müssen nicht nur gespeichert werden können. Sie müssen auch später wieder auffindbar sein.

Quelle: [Fundamental Personal Information Management Activities – Organisation, Finding and Keeping (Literaturübersicht)](https://doi.org/10.1080/00049670.2013.875452)

### 2.5 Recognition over Recall – Wiedererkennen statt Erinnern

Die Usability-Forschung unterscheidet zwischen Wiedererkennen und aktivem Erinnern.

Eine sichtbare Auswahl an Möglichkeiten ist häufig einfacher zu bedienen als eine Oberfläche, die voraussetzt, dass Nutzer sich Funktionen, Ablageorte oder frühere Entscheidungen merken.

Übertragung:

- Zuletzt verwendete Inhalte sichtbar machen.
- Kontextinformationen bereitstellen.
- Aktionen dort anbieten, wo sie gebraucht werden.
- Keine unnötige Abhängigkeit von versteckten Gesten oder Tastenkombinationen.
- Kontextbezogene Hilfen statt umfangreicher Einführungstutorials.

**Gestaltungsprinzip:** Die Oberfläche soll möglichst wenig voraussetzen, was der Nutzer aus dem Gedächtnis abrufen muss.

Quelle: [Nielsen Norman Group – Memory: Recognition and Recall in User Interfaces](https://www.nngroup.com/articles/recognition-and-recall/)

### 2.6 Direct Manipulation – Unmittelbar mit Objekten arbeiten

Hutchins, Hollan und Norman (1985) beschreiben die Vorteile direkter Interaktion. Je geringer der Abstand zwischen der Absicht des Nutzers und der notwendigen Bedienhandlung, desto unmittelbarer fühlt sich die Interaktion an.

Übertragung:

- Aufgaben direkt bearbeiten.
- Notizen unmittelbar Projekten zuordnen.
- Informationen möglichst ohne Umwege verschieben oder verknüpfen.
- Änderungen sofort sichtbar machen.
- Aktionen reversibel gestalten, wo es sinnvoll ist.

**Gestaltungsprinzip:** Die Software sollte möglichst wenige Übersetzungsschritte zwischen dem Gedanken des Nutzers und der tatsächlichen Handlung verlangen.

Quelle: [Hutchins et al. – Direct Manipulation Interfaces (1985)](https://doi.org/10.1207/s15327051hci0104_2)

### 2.7 Progressive Disclosure – Komplexität schrittweise zeigen

Nielsen beschreibt Progressive Disclosure als Strategie, bei der zunächst nur die wichtigsten Funktionen und Informationen sichtbar sind. Erweiterte Möglichkeiten werden erst bei Bedarf angeboten.

Übertragung:

- Kompakte Dashboard-Ansichten.
- Detailinformationen erst nach Interaktion.
- Erweiterte Funktionen nicht permanent sichtbar machen.
- Zusammengehörige Informationen ohne unnötige Seitenwechsel zugänglich halten.

**Gestaltungsprinzip:** Einfachheit im Einstieg, ausreichende Tiefe bei Bedarf.

Quelle: [Nielsen Norman Group – Progressive Disclosure](https://www.nngroup.com/articles/progressive-disclosure/)

---

## 3. Abgeleitete Gestaltungsprinzipien

Aus den Forschungsansätzen ergeben sich sieben zentrale Prinzipien für die Entwicklung.

| Prinzip | Bedeutung für den Personal Hub |
|---|---|
| Situative Relevanz | Aktuell wichtige Informationen hervorheben |
| Niedrige Interaktionskosten | Wenige Schritte zwischen Absicht und Handlung |
| Kontext erhalten | Informationen und Zusammenhänge beim Wiedereinstieg bereitstellen |
| Wiedererkennen ermöglichen | Sichtbare Orientierung statt unnötiger Gedächtnisleistung |
| Direkte Manipulation | Inhalte möglichst unmittelbar bearbeiten |
| Progressive Komplexität | Details und Funktionen erst bei Bedarf zeigen |
| Aufmerksamkeit respektieren | Keine unnötigen Hinweise, Listen oder Benachrichtigungen |

Diese Prinzipien sind als Gestaltungsgrundlage zu verstehen. Sie sind keine starre Designvorschrift und müssen im konkreten Nutzungskontext überprüft werden.

---

## 4. Konkrete Anforderungen an das Dashboard

Das Dashboard ist die zentrale Oberfläche des Personal Hub und soll eine eigenständige Informationsarchitektur erhalten.

Es soll nicht einfach alle vorhandenen Daten zusammenführen, sondern einen situationsbezogenen Überblick ermöglichen.

### 4.1 Inhaltliche Bereiche

Zu untersuchen und gegebenenfalls umzusetzen sind:

- **Heute:** Termine und zeitlich relevante Verpflichtungen.
- **Aufmerksamkeit:** Aufgaben und Themen, bei denen eine Handlung oder Entscheidung ansteht.
- **Projekte:** Aktuelle Projekte, relevante Veränderungen und offene Punkte.
- **Zuletzt:** Chronologische Übersicht der zuletzt bearbeiteten Notizen und Einträge.
- **Eingang:** Noch nicht zugeordnete Informationen aus der Inbox.
- **Demnächst:** Relevante Termine und zeitliche Anforderungen.

Die endgültige Anordnung und Gewichtung soll nicht vorweggenommen werden. Sie ist Gegenstand der Interfaceentwicklung.

### 4.2 Informationshierarchie

Das Dashboard sollte mindestens drei Informationsebenen unterscheiden:

1. **Überblick:** Was ist aktuell relevant?
2. **Kontext:** Warum ist es relevant und womit hängt es zusammen?
3. **Handlung:** Was kann ich unmittelbar damit tun?

Beispiel: Ein Projekt wird auf dem Dashboard kompakt dargestellt. Beim Öffnen erscheinen der letzte Bearbeitungsstand, offene Fragen, zugehörige Aufgaben und relevante Notizen.

### 4.3 Keine reine Aufgabenliste

Das Dashboard soll nicht sämtliche unerledigten Dinge gleichberechtigt darstellen.

Es muss zwischen zeitlich gebundenen Verpflichtungen, aktuell erforderlicher Aufmerksamkeit und bewusst zurückgestellten Vorhaben unterscheiden können.

Ein Projekt, das gerade nicht bearbeitet wird, ist nicht automatisch ein Problem.

---

## 5. Konkrete Anforderungen an die Interaktion

### 5.1 Schnellerfassung

Die Erfassung muss möglichst niedrigschwellig sein.

- Text und Diktat sollen schnell erreichbar sein.
- Eine Information muss zunächst nicht vollständig kategorisiert werden.
- Die spätere Zuordnung zu Notiz, Aufgabe oder Projekt soll einfach möglich sein.
- Die Erfassung darf nicht durch umfangreiche Formulare behindert werden.

### 5.2 Kontextbezogene Aktionen

Aktionen sollten unmittelbar im jeweiligen Zusammenhang angeboten werden.

Beispiele:

- Eine Notiz einem Projekt zuordnen.
- Aus einer Notiz eine Aufgabe erstellen.
- Eine Aufgabe als erledigt markieren.
- Eine Aufgabe zeitlich verschieben.
- Von einem Kalendereintrag zu einem relevanten Projekt wechseln.

Die gleichen Aktionen müssen nicht an mehreren Stellen unterschiedlich funktionieren.

### 5.3 Projekt-Wiedereinstieg

Beim Öffnen eines Projekts soll eine kompakte Wiedereinstiegsansicht zur Verfügung stehen:

- Letzter Bearbeitungsstand
- Letzte relevante Änderungen
- Offene Fragen
- Aktuelle Entscheidungen
- Zugehörige Aufgaben und Notizen
- Mögliche nächste Schritte

KI kann diese Informationen später zusammenfassen und Vorschläge machen. Solche Vorschläge müssen nachvollziehbar sein und vom Nutzer bestätigt werden können.

### 5.4 Direkte und reversible Bedienung

- Änderungen sollen unmittelbar sichtbar sein.
- Häufige Aktionen sollten ohne unnötige Dialoge funktionieren.
- Kritische oder schwer rückgängig zu machende Aktionen benötigen eine entsprechende Absicherung.
- Wo möglich, sollten Rückgängig-Funktionen angeboten werden.
- Drag-and-drop ist nur dort einzusetzen, wo es einen echten Bedienvorteil bietet.

### 5.5 Suche und Navigation

Beide Zugänge müssen gleichberechtigt unterstützt werden:

- Direkte Suche nach Inhalten.
- Navigation über Notizbücher, Register, Projekte und Kontexte.
- Chronologische Orientierung über zuletzt verwendete Inhalte.
- Sichtbare Verknüpfungen zwischen zusammengehörigen Informationen.

---

## 6. Visuelles Design und Nutzungserlebnis

Das visuelle Design ist kein nachträglicher Dekorationsschritt, sondern Bestandteil der Gebrauchstauglichkeit.

Zu untersuchen sind insbesondere:

- Klare visuelle Hierarchie.
- Gute Lesbarkeit und angemessene Informationsdichte.
- Konsistente Gestaltung wiederkehrender Elemente.
- Eindeutige visuelle Rückmeldungen auf Aktionen.
- Angenehme, ruhige Gestaltung ohne übermäßige visuelle Unruhe.
- Gute Bedienbarkeit auf Desktop und mobilen Geräten.
- Barrierearme Bedienung und ausreichende Kontraste.

Die Oberfläche darf durchaus einen eigenständigen Charakter entwickeln. Sie sollte nicht wie eine gewöhnliche Verwaltungssoftware wirken.

Gleichzeitig darf gestalterische Originalität nicht zulasten der Verständlichkeit gehen.

---

## 7. Vorgehen für die weitere Entwicklung

Es wird empfohlen, das Interaktionsdesign nicht unmittelbar durch Implementierung einzelner Komponenten festzulegen.

Stattdessen sollte ein iterativer Prozess erfolgen.

### Phase 1 – Bestehende Anwendung analysieren

- Bestehende Seiten und Komponenten untersuchen.
- Aktuelle Bedienwege nachvollziehen.
- Wiederkehrende Interaktionen identifizieren.
- Schwachstellen und unnötige Bedienhandlungen feststellen.
- Technische und gestalterische Rahmenbedingungen berücksichtigen.

### Phase 2 – Nutzungsszenarien definieren

Beispielsweise:

1. Ich öffne den Personal Hub und möchte wissen, was heute wichtig ist.
2. Mir fällt eine Idee ein und ich möchte sie sofort festhalten.
3. Ich möchte nach mehreren Wochen an einem Projekt weiterarbeiten.
4. Ich möchte eine Aufgabe erledigen, ohne dafür erst mehrere Bereiche öffnen zu müssen.
5. Ich suche eine Information, von der ich nur noch ungefähr weiß, wann oder in welchem Zusammenhang ich sie festgehalten habe.

### Phase 3 – Interaktionskonzepte entwickeln

Für die zentralen Szenarien unterschiedliche Bedienvarianten entwerfen und vergleichen.

Insbesondere das Dashboard sollte in mehreren Varianten untersucht werden.

### Phase 4 – Prototypen und Evaluation

- Interaktive Prototypen erstellen.
- Typische Nutzungsszenarien durchspielen.
- Bedienwege und Interaktionskosten vergleichen.
- Verständlichkeit und subjektive Bedienqualität bewerten.
- Erkenntnisse in die Gestaltung übernehmen.

### Phase 5 – Schrittweise implementieren

Die Entwicklung erfolgt modular und auf Grundlage der bestehenden Architektur.

Das Dashboard und die zentralen Interaktionsmuster sollten früh getestet werden, bevor die übrigen Bereiche umfassend ausgebaut werden.

---

## 8. Qualitätskriterien

Die Gestaltung sollte anhand konkreter Kriterien bewertet werden:

- Wie schnell kann eine neue Information erfasst werden?
- Wie viele Schritte benötigt eine häufige Handlung?
- Ist auf Anhieb erkennbar, was gerade relevant ist?
- Kann ein unterbrochenes Projekt ohne längere Suche wieder aufgenommen werden?
- Sind Zusammenhänge zwischen Aufgaben, Notizen, Projekten und Terminen verständlich?
- Werden Nutzer durch die Oberfläche unterstützt oder mit Informationen überlastet?
- Funktioniert die Anwendung auch bei unregelmäßiger Nutzung?
- Ist die Bedienung angenehm und konsistent?

Wichtig: Nicht nur die Anzahl der Klicks messen. Auch Orientierung, Verständlichkeit, kognitive Belastung und subjektives Nutzungserlebnis gehören zur Bewertung.

---

## 9. Arbeitsauftrag an Cursor / Claude

Nutze dieses Dokument als Forschungs- und Gestaltungsgrundlage für die Weiterentwicklung des Personal Hub.

**Wichtig:**

1. Analysiere zunächst die bestehende Anwendung und ihre Architektur. Verändere noch keine bestehenden Funktionen.
2. Prüfe, welche der beschriebenen Gestaltungsprinzipien bereits umgesetzt sind und wo Verbesserungspotenzial besteht.
3. Entwickle mehrere konkrete Interaktionskonzepte für das Dashboard.
4. Untersuche insbesondere innovative, aber verständliche Bedienmuster für Notizen, Aufgaben und Projekte.
5. Berücksichtige die vorhandene technische Architektur und vermeide unnötige Abhängigkeiten.
6. Erstelle zunächst visuelle und möglichst interaktive Prototypen, bevor du größere Änderungen implementierst.
7. Begründe Gestaltungsvorschläge anhand der Forschungsgrundlage und der konkreten Nutzungsszenarien.
8. Trenne technische Notwendigkeiten von gestalterischen Entscheidungen.

**Keine vorschnelle Implementierung:** Zunächst sollen Optionen sichtbar gemacht, verglichen und gemeinsam bewertet werden.

## 10. Leitgedanke

Der Personal Hub soll kein System sein, das den Nutzer dazu zwingt, seine Arbeit an die Software anzupassen.

Er soll eine Umgebung schaffen, in der Informationen leicht erfasst, Zusammenhänge erkannt, Vorhaben organisiert und unterbrochene Tätigkeiten wieder aufgenommen werden können.

**Die Qualität des Systems zeigt sich nicht daran, wie viele Funktionen es besitzt, sondern daran, wie selbstverständlich und angenehm Menschen damit arbeiten können.**