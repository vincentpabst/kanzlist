# Benutzerhandbuch

Diese Anleitung richtet sich an alle, die mit Kanzlist Sitzungen transkribieren und Protokolle erstellen,
zum Beispiel Sitzungsdienst, Schriftführung und Sachbearbeitung. Technische Kenntnisse braucht es dafür nicht.

**Inhalt**

0. [Vor der Aufnahme: Hinweis an die Beteiligten](#0-vor-der-aufnahme-hinweis-an-die-beteiligten)
1. [Anmelden](#1-anmelden)
2. [Aufnahme hochladen](#2-aufnahme-hochladen)
3. [Warten auf das Ergebnis](#3-warten-auf-das-ergebnis)
4. [Transkript bearbeiten](#4-transkript-bearbeiten)
5. [Protokoll herunterladen](#5-protokoll-herunterladen)
6. [Aufnahmen verwalten und löschen](#6-aufnahmen-verwalten-und-löschen)
7. [Tastenkürzel](#7-tastenkürzel)
8. [Tipps für gute Ergebnisse](#8-tipps-für-gute-ergebnisse)
9. [Häufige Fragen](#9-häufige-fragen)

---

## 0. Vor der Aufnahme: Hinweis an die Beteiligten

Kanzlist nimmt nichts auf; es verarbeitet Aufnahmen, die Sie mitbringen. Die Aufnahme selbst muss rechtmäßig
entstanden sein. Das nicht öffentlich gesprochene Wort darf nach § 201 StGB nicht unbefugt aufgenommen **oder verwendet** werden.
Wie das in Ihrem Haus geregelt ist (Geschäftsordnung, Dienstanweisung, Einwilligung), legt Ihre Organisation fest.

Bewährt hat sich eine **Ansage zu Beginn der Aufnahme**. Damit steht der Hinweis gleich mit in der Aufnahme und im Transkript:

> „Hinweis: Diese Sitzung wird zur Erstellung des Protokolls aufgezeichnet und anschließend auf einem Server
> der [Organisation] automatisch verschriftlicht. Es werden keine Cloud-Dienste genutzt. Die Aufnahme wird
> nach Fertigstellung des Protokolls, spätestens nach [X] Tagen, gelöscht. Wer damit nicht einverstanden ist,
> sagt das bitte jetzt. Dann [wird nicht aufgezeichnet / wird der Beitrag nicht aufgezeichnet / wird manuell protokolliert].“

Bei externen Teilnehmenden kann man sich das fertige Protokoll zusätzlich bestätigen lassen.

Beim Hochladen bestätigen Sie in Kanzlist, dass die Beteiligten informiert wurden bzw. eingewilligt haben.
Diese Bestätigung wird mit Ihrem Benutzernamen und Zeitpunkt gespeichert und im exportierten Protokoll vermerkt.

## 1. Anmelden

Öffnen Sie die Adresse, die Ihre IT Ihnen genannt hat (z. B. `https://kanzlist.intern`), und melden Sie sich
mit Benutzername und Passwort an. Ihr Konto legt die IT an.

- Nach fünf falschen Versuchen wird die Anmeldung für 15 Minuten gesperrt.
- **Abmelden** finden Sie oben rechts. Melden Sie sich an gemeinsam genutzten Rechnern immer ab.

> **Hinweis:** Alle angemeldeten Personen sehen alle Aufnahmen. Wenn das in Ihrer Organisation nicht passt,
> sprechen Sie mit der IT. Eine Rechteverwaltung pro Gremium steht auf der Roadmap.

## 2. Aufnahme hochladen

Auf der Startseite unter **„Neue Aufnahme“**:

1. **Datei wählen:** Ziehen Sie die Audio- oder Videodatei in das Feld oder klicken Sie auf *auswählen*.
   Möglich sind u. a. mp3, wav, m4a, mp4, ogg, opus, flac und webm, bis 2 GB.
2. **Titel** (optional): z. B. „Sitzung des Bauausschusses, 12.03.2026“. Ohne Titel wird der Dateiname verwendet.
3. **Sprache:** Voreingestellt ist Deutsch. Bei gemischtsprachigen Aufnahmen „Automatisch erkennen“ wählen.
4. **Sprecher erkennen:** Lassen Sie den Haken gesetzt, wenn mehrere Personen sprechen.
   - **Anzahl Sprecher**: Wenn Sie die genaue Zahl der Redner kennen, tragen Sie sie ein. Das verbessert die Zuordnung deutlich.
   - Alternativ **mindestens / höchstens**, wenn Sie nur eine ungefähre Zahl kennen.
5. **Bestätigung:** Haken setzen, dass die Beteiligten informiert wurden bzw. eingewilligt haben (siehe Abschnitt 0).
   Ohne diese Bestätigung startet keine Verarbeitung.
6. Auf **„Hochladen & transkribieren“** klicken. Ein Balken zeigt den Upload-Fortschritt.

## 3. Warten auf das Ergebnis

Nach dem Upload sehen Sie eine Fortschrittsanzeige mit den einzelnen Schritten:

| Schritt | Bedeutung |
| --- | --- |
| Modell wird geladen | Das KI-Modell wird vorbereitet |
| Transkription läuft | Die Sprache wird in Text umgewandelt |
| Wort-Zeitstempel werden ausgerichtet | Jedes Wort bekommt seine genaue Zeit |
| Sprecher werden erkannt | Die Stimmen werden unterschieden |
| Ergebnis wird gespeichert | Fast fertig |

**Wie lange dauert das?** Das hängt von der Server-Hardware und der Länge der Aufnahme ab. Mit Grafikkarte
geht es deutlich schneller als in Echtzeit; Ihre IT kann Ihnen einen Erfahrungswert nennen.
Die Sprechererkennung braucht oft einen großen Teil der Zeit.

Sie können die Seite schließen; die Verarbeitung läuft auf dem Server weiter. Aufträge werden nacheinander
abgearbeitet. Sind mehrere hochgeladen, steht Ihrer auf „Wartet“.

Wenn etwas schiefgeht, erscheint **„Die Verarbeitung ist fehlgeschlagen“** mit einer Fehlermeldung.
Mit **„Erneut versuchen“** wird der Auftrag neu eingereiht. Hilft das nicht, geben Sie die Fehlermeldung an die IT weiter.

## 4. Transkript bearbeiten

Ist die Verarbeitung fertig, öffnet sich der Editor. Links stehen Protokolldaten, Sprecher und Download,
rechts Player und Text.

**Alle Änderungen werden automatisch gespeichert.** Oben rechts im Player sehen Sie den Stand:
„Gespeichert ✓“, „Ungespeichert …“ oder eine Fehlermeldung.

### Protokolldaten

Titel, Datum, Ort und **Notizen / Beschlüsse** erscheinen oben im exportierten Protokoll.

### Sprecher benennen

Die KI kennt keine Namen, sie nummeriert nur („Sprecher 1“, „Sprecher 2“, …). So vergeben Sie die Namen:

1. Klicken Sie im Text auf eine Zeitangabe, um die Stelle anzuhören.
2. Tragen Sie links unter **Sprecher** den Namen ein, z. B. „Bürgermeisterin Schulz“.
   Der Name ändert sich sofort überall.

Weitere Möglichkeiten:

- **Zwei Nummern sind dieselbe Person** (kommt vor, wenn jemand z. B. ins Mikrofon und später vom Platz spricht):
  Beim überzähligen Sprecher im Auswahlfeld **„↪ an …“** die richtige Person wählen. Alle Absätze werden übertragen.
- **Ein Absatz ist falsch zugeordnet:** Im Absatz links das Sprecher-Auswahlfeld ändern,
  oder den Absatz anklicken und <kbd>Alt</kbd>+<kbd>1</kbd> … <kbd>9</kbd> drücken.
- **Jemand fehlt ganz:** „+ Sprecher hinzufügen“.

### Text korrigieren

Klicken Sie in einen Absatz und tippen Sie einfach.

| Aktion | So geht’s |
| --- | --- |
| Absatz teilen (z. B. Sprecherwechsel mitten im Absatz) | Cursor setzen, <kbd>Strg</kbd>+<kbd>Enter</kbd> oder ✂ |
| Mit vorherigem Absatz verbinden | <kbd>Rücktaste</kbd> am Absatzanfang oder ⤒ |
| Absatz löschen | ✕ rechts am Absatz |
| Falsch erkannte Namen überall korrigieren | Oben „Suchen“ und „Ersetzen durch“ ausfüllen, „Alle ersetzen“ |

**Tipp:** Eigennamen, Ortsteile und Fachbegriffe (z. B. „B-Plan Nr. 47 Am Mühlbach“) erkennt die KI oft falsch.
Mit *Suchen & Ersetzen* korrigieren Sie alle Stellen auf einmal.

### Anhören

- Klick auf eine **Zeitangabe** spielt ab dieser Stelle ab.
- Der gerade gesprochene Absatz wird farbig hervorgehoben. Mit **„mitlaufen“** scrollt der Text automatisch mit.
- Die **Geschwindigkeit** lässt sich von 0,75× bis 2× einstellen.

### Zurück zum Original

- **„Änderungen verwerfen“** stellt das ursprüngliche KI-Transkript wieder her. Alle Ihre Korrekturen gehen verloren.
- **„Neu transkribieren“** lässt die Aufnahme komplett neu verarbeiten, z. B. mit anderer Sprecherzahl. Auch dabei gehen Korrekturen verloren.

## 5. Protokoll herunterladen

Links unter **Herunterladen**:

| Format | Wofür |
| --- | --- |
| **Word-Protokoll** (.docx) | Weiterbearbeitung in Word/LibreOffice, Ablage, Ratsinformationssystem |
| **Druckansicht / PDF** | Öffnet eine Druckansicht; mit <kbd>Strg</kbd>+<kbd>P</kbd> drucken oder „Als PDF speichern“ |
| **Markdown-Protokoll** | Wikis, Git, Wissensdatenbanken |
| **Text** | Reiner Text, überall einfügbar |
| **Untertitel SRT / WebVTT** | Untertitel für Video-Aufzeichnungen (z. B. Livestream-Archiv), barrierefrei |
| **JSON (Rohdaten)** | Weiterverarbeitung durch andere Programme |

Optionen:

- **Aufeinanderfolgende Beiträge zusammenfassen:** Mehrere Absätze derselben Person hintereinander werden zu einem Beitrag.
- **Zeitstempel:** Zeitangaben vor jedem Beitrag ein- oder ausblenden.

> **Wichtig:** Ein automatisches Transkript ist kein fertiges Protokoll. Prüfen Sie es immer, bevor Sie es weitergeben oder veröffentlichen.

## 6. Aufnahmen verwalten und löschen

Die Startseite listet alle Aufnahmen mit Status, Dauer und Upload-Zeitpunkt. Laufende Aufträge aktualisieren sich von selbst.

- **Löschen** entfernt Audiodatei und Transkript endgültig vom Server. Es gibt keinen Papierkorb.
- Je nach Einstellung der IT werden Aufnahmen nach einer **Löschfrist** automatisch gelöscht.
  Laden Sie das fertige Protokoll deshalb rechtzeitig herunter.

## 7. Tastenkürzel

| Tasten | Wirkung |
| --- | --- |
| <kbd>Strg</kbd>+<kbd>Leertaste</kbd> | Wiedergabe / Pause |
| <kbd>Alt</kbd>+<kbd>←</kbd> / <kbd>Alt</kbd>+<kbd>→</kbd> | 5 Sekunden zurück / vor |
| <kbd>Strg</kbd>+<kbd>Enter</kbd> | Absatz am Cursor teilen |
| <kbd>Rücktaste</kbd> am Absatzanfang | Mit vorherigem Absatz verbinden |
| <kbd>Alt</kbd>+<kbd>1</kbd> … <kbd>9</kbd> | Aktivem Absatz Sprecher 1–9 zuweisen |
| <kbd>Enter</kbd> im Suchfeld | Zum ersten Treffer springen |

## 8. Tipps für gute Ergebnisse

- **Aufnahme direkt vom Mischpult / der Konferenzanlage** ist viel besser als ein Handy auf dem Tisch.
- **Anzahl der Sprecher angeben**, wenn bekannt. Das ist der größte Hebel für eine gute Sprecherzuordnung.
- **Durcheinanderreden** und Zwischenrufe kann keine KI sauber trennen. Rechnen Sie dort mit Nacharbeit.
- **Lange Pausen** (z. B. Sitzungsunterbrechung) vorher herausschneiden spart Zeit, ist aber nicht nötig.
- Sehr **leise Redner** fern vom Mikrofon werden manchmal nicht oder einem anderen Sprecher zugeordnet.

## 9. Häufige Fragen

**Verlassen meine Daten das Haus?**
Nein. Audio und Text werden ausschließlich auf dem eigenen Server verarbeitet und gespeichert.
Die Oberfläche lädt nichts von fremden Servern.

**Warum heißt ein Sprecher „Sprecher 1“, obwohl ich die Anzahl angegeben habe?**
Die Erkennung unterscheidet Stimmen, kennt aber keine Namen. Die Namen tragen Sie im Editor ein.

**Ist alles „Sprecher 1“?**
Dann war die Sprechererkennung aus oder ist auf dem Server nicht eingerichtet. Im Editor steht unten links ein entsprechender Hinweis. Wenden Sie sich an die IT.

**„Sitzung abgelaufen“ beim Hochladen oder Speichern?**
Seite neu laden (<kbd>F5</kbd>) bzw. neu anmelden. Ungespeicherte Änderungen der letzten Sekunden können dabei verloren gehen.

**Die Datei ist zu groß.**
Maximal 2 GB. Video-Dateien vorher in eine Audiodatei (z. B. mp3 oder m4a) umwandeln. Das macht sie viel kleiner.
