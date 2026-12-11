# Kanzlist

**Sitzungen lokal transkribieren, ohne Cloud.**

*Ein Kanzlist war früher der Schreiber einer Kanzlei oder Behörde: Er schrieb mit, fertigte Reinschriften und Protokolle an. Genau das macht diese Software, nur lokal und mit KI.*

Audio hochladen → Whisper transkribiert → pyannote erkennt die Sprecher → im Browser korrigieren
und Namen zuordnen → Protokoll als Word, PDF, Markdown, Text, Untertitel oder JSON herunterladen.

> **Status: MVP / Proof of Concept.** Läuft stabil im Test, ist aber kein fertiges Produkt.
> 🔥 **Roast it, please.** Kritik, Issues und Hinweise sind ausdrücklich erwünscht.
> ⭐ Wenn dir die Idee gefällt, freue ich mich über einen Stern.

---

## Wofür?

Hauptanwendungsfall ist die **öffentliche Verwaltung**:

- Sitzungen von Stadtrat, Gemeinderat und Kreistag
- Ausschusssitzungen
- Dienstberatungen, Teambesprechungen, Interviews

Viele Transkriptions-Angebote sind SaaS-Dienste. Häufig steckt dahinter ein US-Konzern
oder dessen Cloud, auch wenn „Server in Deutschland“ draufsteht. Solche Anbieter können nach dem
US **CLOUD Act** verpflichtet werden, Daten herauszugeben, selbst wenn diese in EU-Rechenzentren liegen.
Das wird im Vertrieb selten erwähnt.

Kanzlist ist die Alternative dazu: **Alles läuft auf eigener Hardware.** Aufnahmen und Transkripte
verlassen das Haus nicht.

| | Kanzlist | typischer SaaS-Dienst |
| --- | --- | --- |
| Wo werden Audio und Text verarbeitet? | eigener Server | Rechenzentrum des Anbieters |
| Drittlandübermittlung / CLOUD Act | entfällt | im Einzelfall zu prüfen |
| Laufende Kosten | Strom, Hardware | pro Minute / pro Nutzer |
| Externe Ressourcen in der Oberfläche | keine (CSP-erzwungen) | meist CDNs, Tracking, Fonts |
| Löschung | selbst steuerbar (Löschfrist) | laut AV-Vertrag |

## Funktionen

- **Upload** von Audio und Video (mp3, wav, m4a, mp4, ogg, opus, flac, webm, …) bis 2 GB
- **Transkription** mit Whisper large-v3 (faster-whisper/WhisperX) und wortgenauen Zeitstempeln
- **Sprechererkennung** mit pyannote (community-1), optional mit bekannter Sprecherzahl
- **Editor** im Browser: Text korrigieren, Sprecher benennen und zusammenführen, Absätze teilen und
  verbinden, Suchen & Ersetzen (z. B. Eigennamen), Wiedergabe ab jeder Stelle, automatisches Speichern
- **Export**: Word (.docx), Druckansicht/PDF, Markdown, Text, SRT, WebVTT, JSON
- **Anmeldung** mit Benutzerkonten, CSRF-Schutz, Login-Drosselung
- **Löschfristen**: Aufnahmen werden nach *n* Tagen automatisch gelöscht
- **Keine externen Abhängigkeiten zur Laufzeit**: kein CDN, keine Web-Fonts, kein Tracking.
  Nach dem ersten Modell-Download auch komplett offline betreibbar.

## Getestet auf

- **NVIDIA DGX Spark**
- **NVIDIA GeForce RTX 4070** (12 GB, Windows 11 + WSL2 + Docker Desktop)

Beides läuft problemlos. Ohne GPU geht es auch, dann aber deutlich langsamer (siehe Betriebshandbuch).

## Schnellstart

Voraussetzungen: Docker mit GPU-Zugriff (NVIDIA Container Toolkit) und ein Hugging-Face-Token
für die Sprechererkennung. Details stehen im [Betriebshandbuch](docs/BETRIEB.md).

```bash
git clone <repo-url> kanzlist && cd kanzlist
cp .env.example .env              # HF_TOKEN eintragen
docker compose up -d --build
docker compose exec -u www-data web php bin/console app:user:add admin
```

→ <http://localhost:8080>, dann mit `admin` anmelden.

Der erste Build lädt PyTorch und CUDA (ca. 6–8 GB). Beim ersten Job kommen die Modelle dazu
(ca. 5 GB). Danach ist alles zwischengespeichert.

## Dokumentation

- 📘 [Benutzerhandbuch](docs/BENUTZERHANDBUCH.md): Aufnahme hochladen, Transkript korrigieren, Protokoll exportieren
- 🛠️ [Betriebshandbuch](docs/BETRIEB.md): Installation, Benutzer, Netzwerk/TLS, Offline-Betrieb, Löschfristen, Backup, Update

## Aufbau

```text
web/      Symfony 7.4 LTS (PHP 8.4, Apache) + Tabler UI (lokal eingebunden): Upload, Editor, Export, Anmeldung – keine Datenbank
worker/   Python + WhisperX 3.8 (faster-whisper large-v3, Alignment, pyannote community-1)
data/     Laufzeitdaten (nicht im Repo):
            jobs/<id>/{meta.json, audio.*, transcript.json, transcript.original.json}
            config/users.json   Benutzer (Passwörter nur als Hash)
            sessions/           Anmelde-Sitzungen
docs/     Benutzer- und Betriebshandbuch
```

Web und Worker kommunizieren nur über Dateien in `data/jobs`. Dadurch ist der Worker austauschbar,
siehe Roadmap.

## Roadmap / TODO

- [ ] **Externe STT-Modelle** über OpenAI-kompatible APIs (z. B. souveräne Anbieter, Landesrechenzentren,
      kommunale IT-Dienstleister), für Organisationen ohne eigene GPU
- [ ] Sprechererkennung in dieser Kombination lösen: pyannote braucht die Wort-Zeitstempel und
      die Audiodaten lokal, was sich mit reinen Text-APIs schlecht verträgt
- [ ] Anwendung professionalisieren: Tests, CI, Rollen/Rechte pro Gremium, Audit-Log
- [ ] Mehrere Worker / Warteschlange für größere Installationen
- [ ] Vorlagen für Sitzungsprotokolle (Tagesordnungspunkte, Beschlüsse, Abstimmungen)
- [ ] Barrierefreiheit (BITV 2.0) prüfen und nachbessern

Ideen und Pull Requests sind willkommen. Bitte vorher kurz über ein Issue abstimmen, solange die Lizenzfrage offen ist (siehe unten).

## Urheberrecht & Nutzungsrecht

**© 2026 Vincent Pabst. Alle Rechte vorbehalten.**

Dieses Repository ist öffentlich einsehbar, steht aber **derzeit unter keiner Open-Source-Lizenz**.
Es wird kein Recht eingeräumt, die Software zu nutzen, zu verändern oder weiterzugeben (Details in [LICENSE](LICENSE)).

**Nutzungsrecht anfragen:** [info@vincentpabst.de](mailto:info@vincentpabst.de) oder über LinkedIn (Vincent Pabst).

Wenn sich Interesse, Förderung oder eine Community für Pflege und Weiterentwicklung findet,
kommt eine passende Lizenz dazu. Für Verwaltungen, die mitmachen wollen, bin ich offen für Gespräche.

Verwendete Drittkomponenten (u. a. Symfony, WhisperX, faster-whisper, pyannote.audio, PyTorch) und
KI-Modelle (Whisper, pyannote) stehen unter ihren eigenen Lizenzen bzw. Nutzungsbedingungen.

## Haftungsausschluss

MVP / Proof of Concept. Keine Gewähr für Richtigkeit und Vollständigkeit der Transkripte.
Automatische Transkripte müssen vor der Verwendung als Protokoll **immer von einem Menschen geprüft** werden.
Vor dem Einsatz mit echten Sitzungsaufnahmen sollten Datenschutz (DSGVO, ggf. Landesdatenschutzgesetz),
IT-Sicherheit und Personalvertretung eingebunden werden.

Kanzlist nimmt selbst nichts auf. Die Aufnahme muss rechtmäßig entstanden sein (Information/Einwilligung der Beteiligten,
§ 201 StGB). Vor jeder Verarbeitung muss das in der Anwendung bestätigt werden; die Bestätigung wird mit Benutzer und Zeitpunkt
gespeichert und im Protokoll vermerkt. Ein Vorschlag für die Ansage zu Beginn der Aufnahme steht im
[Benutzerhandbuch](docs/BENUTZERHANDBUCH.md#0-vor-der-aufnahme-hinweis-an-die-beteiligten).
