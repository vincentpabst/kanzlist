# Betriebshandbuch

Für IT und Administration: Installation, Benutzerverwaltung, Netzwerk, Datenschutz-Einstellungen, Backup und Update.

**Inhalt**

1. [Systemvoraussetzungen](#1-systemvoraussetzungen)
2. [Installation](#2-installation)
3. [Benutzer verwalten](#3-benutzer-verwalten)
4. [Konfiguration (.env)](#4-konfiguration-env)
5. [Betrieb im Netzwerk (TLS / Reverse Proxy)](#5-betrieb-im-netzwerk-tls--reverse-proxy)
6. [Offline-Betrieb](#6-offline-betrieb)
7. [Datenschutz: Daten, Löschfristen, Protokolle](#7-datenschutz-daten-löschfristen-protokolle)
8. [Backup und Wiederherstellung](#8-backup-und-wiederherstellung)
9. [Update](#9-update)
10. [Fehlersuche](#10-fehlersuche)
11. [Entwicklung ohne Docker](#11-entwicklung-ohne-docker)

---

## 1. Systemvoraussetzungen

| Komponente | Empfehlung |
| --- | --- |
| GPU | NVIDIA mit ≥ 10 GB VRAM (getestet: RTX 4070 12 GB, DGX Spark) |
| RAM | ≥ 16 GB |
| Speicher | ≈ 20 GB für Images und Modelle, dazu Platz für Aufnahmen (1 h Audio: ca. 30 MB als mp3/m4a bis ca. 650 MB als unkomprimiertes WAV) |
| Betriebssystem | Linux mit Docker Engine + NVIDIA Container Toolkit, oder Windows 11 mit WSL2 + Docker Desktop |
| Netzwerk | Nur für Installation/Update: Docker Hub, Packagist, PyPI, Hugging Face |

**Ohne GPU** läuft es auch: in der `.env` `DEVICE=cpu` und `COMPUTE_TYPE=int8` setzen und in der `docker-compose.yml`
den `deploy`-Block des Workers entfernen. Rechnen Sie dann mit einem Vielfachen der Aufnahmedauer.

GPU-Test:

```bash
docker run --rm --gpus all nvidia/cuda:12.4.1-base-ubuntu22.04 nvidia-smi
```

## 2. Installation

### 2.1 Hugging-Face-Token (für die Sprechererkennung)

1. Konto auf <https://huggingface.co> anlegen.
2. Die Nutzungsbedingungen von
   [pyannote/speaker-diarization-community-1](https://huggingface.co/pyannote/speaker-diarization-community-1) akzeptieren.
3. Unter *Settings → Access Tokens* einen Token mit Leserechten (*Read*) erzeugen.

Der Token wird nur zum **einmaligen Download** der Modelle gebraucht. Audiodaten werden nicht an Hugging Face übertragen.

### 2.2 Starten

```bash
git clone <repo-url> kanzlist && cd kanzlist
cp .env.example .env          # HF_TOKEN eintragen, übrige Werte prüfen
docker compose up -d --build
docker compose logs -f worker # wartet auf "Worker gestartet"
```

### 2.3 Ersten Benutzer anlegen

```bash
docker compose exec -u www-data web php bin/console app:user:add admin
```

Danach ist die Oberfläche unter `http://localhost:8080` erreichbar (bzw. `WEB_BIND`/`WEB_PORT`, siehe unten).

> Befehle in der Web-Anwendung immer mit `-u www-data` ausführen, sonst entstehen Dateien,
> auf die der Webserver keinen Zugriff hat.

## 3. Benutzer verwalten

| Aufgabe | Befehl |
| --- | --- |
| Benutzer anlegen / Passwort ändern | `docker compose exec -u www-data web php bin/console app:user:add <name>` |
| Benutzer auflisten | `docker compose exec -u www-data web php bin/console app:user:list` |
| Benutzer entfernen | `docker compose exec -u www-data web php bin/console app:user:list --remove <name>` |
| Passwort per Skript setzen | `echo "$PW" \| docker compose exec -T -u www-data web php bin/console app:user:add <name> --password-stdin` |

- Passwörter: mindestens 10 Zeichen; gespeichert wird nur ein Hash (bcrypt/argon2) in `data/config/users.json`.
- Ein entfernter Benutzer verliert seine Sitzung beim nächsten Seitenaufruf.
- Login-Drosselung: 5 Fehlversuche pro 15 Minuten.
- **Alle Benutzer sehen alle Aufnahmen.** Rollen pro Gremium/Abteilung sind noch nicht umgesetzt.
  Für getrennte Bereiche aktuell getrennte Instanzen betreiben.

## 4. Konfiguration (.env)

| Variable | Standard | Bedeutung |
| --- | --- | --- |
| `WEB_PORT` | `8080` | Port der Weboberfläche |
| `WEB_BIND` | `127.0.0.1` | `127.0.0.1` = nur lokal; `0.0.0.0` = im Netz erreichbar (nur mit TLS-Proxy!) |
| `JOB_RETENTION_DAYS` | `0` | Löschfrist in Tagen; `0` = aus |
| `TRUSTED_PROXIES` | leer | IP/Netz des Reverse Proxys, z. B. `172.16.0.0/12` |
| `TZ` | `Europe/Berlin` | Zeitzone |
| `HF_TOKEN` | leer | Hugging-Face-Token; leer = keine Sprechererkennung |
| `WHISPER_MODEL` | `large-v3` | `large-v3-turbo` ist deutlich schneller und nur wenig ungenauer |
| `DEVICE` / `COMPUTE_TYPE` | `cuda` / `float16` | ohne GPU: `cpu` / `int8` |
| `BATCH_SIZE` | `16` | bei „CUDA out of memory“ auf 8 oder 4 senken |
| `DIARIZATION_MODEL` | `pyannote/speaker-diarization-community-1` | Modell für die Sprechererkennung |
| `HF_HUB_OFFLINE` | nicht gesetzt | `1` = keine Verbindung zu Hugging Face (siehe Offline-Betrieb) |

Nach Änderungen: `docker compose up -d`.

## 5. Betrieb im Netzwerk (TLS / Reverse Proxy)

Die Anwendung spricht selbst nur HTTP. Für den Zugriff über das Netz **immer** einen Reverse Proxy mit TLS davorschalten
(vorhandener Proxy der Verwaltung, nginx, Caddy, Traefik, Apache).

1. In der `.env` `WEB_BIND=127.0.0.1` lassen (Proxy auf demselben Host) oder auf die interne Schnittstelle setzen.
2. `TRUSTED_PROXIES` auf die Adresse des Proxys setzen, damit Symfony HTTPS korrekt erkennt (sichere Cookies).
3. Uploads bis 2 GB zulassen und lange Timeouts setzen.

Beispiel nginx:

```nginx
server {
    listen 443 ssl http2;
    server_name kanzlist.intern;
    ssl_certificate     /etc/ssl/kanzlist.crt;
    ssl_certificate_key /etc/ssl/kanzlist.key;

    client_max_body_size 2100m;
    proxy_request_buffering off;
    proxy_read_timeout 600s;
    proxy_send_timeout 600s;

    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto https;
    }
}
```

Die Anwendung setzt selbst strenge Sicherheits-Header (Content-Security-Policy, X-Frame-Options, Referrer-Policy u. a.).
HSTS bitte am Proxy setzen.

## 6. Offline-Betrieb

Zur Laufzeit lädt die **Weboberfläche keine externen Ressourcen** (keine CDNs, Web-Fonts, Tracker); das erzwingt eine
Content-Security-Policy. Einzige Außenverbindung ist der **Modell-Download des Workers** von Hugging Face beim ersten Job.

Für einen vollständig abgeschotteten Betrieb:

1. Einmal mit Internetzugang einen Job pro verwendeter Sprache durchlaufen lassen. Dabei werden Whisper,
   das Alignment-Modell der Sprache und pyannote geladen; sie liegen im Docker-Volume `models`.
2. In der `.env` `HF_HUB_OFFLINE=1` setzen und `docker compose up -d worker` ausführen.
3. Jetzt kann der Host vom Internet getrennt werden.

Für Air-Gap-Umgebungen ohne jeden Internetzugang lassen sich Images (`docker save`/`docker load`) und
das Volume `models` auf einem anderen Rechner vorbereiten und übertragen.

## 7. Datenschutz: Daten, Löschfristen, Protokolle

**Wo liegt was?** Alles im Verzeichnis `data/` neben der `docker-compose.yml`:

| Pfad | Inhalt | personenbezogen |
| --- | --- | --- |
| `data/jobs/<id>/audio.*` | Original-Aufnahme | ja |
| `data/jobs/<id>/transcript*.json` | Transkript (bearbeitet + Original) | ja |
| `data/jobs/<id>/meta.json` | Titel, Status, hochladender Benutzer | ja |
| `data/config/users.json` | Benutzernamen, Passwort-Hashes | ja |
| `data/sessions/` | Anmelde-Sitzungen | gering |

**Löschfrist:** Mit `JOB_RETENTION_DAYS=30` werden Aufnahme *und* Transkript 30 Tage nach dem Upload automatisch gelöscht
(Prüfung höchstens stündlich, ausgelöst durch Seitenaufrufe). Manuell oder per Cron:

```bash
docker compose exec -u www-data web php bin/console app:jobs:purge            # nutzt JOB_RETENTION_DAYS
docker compose exec -u www-data web php bin/console app:jobs:purge --days=14  # eigene Frist
```

**Information und Einwilligung der Beteiligten:** Kanzlist ist kein Aufnahmegerät, es verarbeitet vorhandene Aufnahmen.
Rechtsgrundlage und Information der Beteiligten (DSGVO Art. 6 und 13, § 201 StGB) regelt die Organisation, z. B. per
Dienstanweisung oder Geschäftsordnung. Kanzlist unterstützt das so:

- Vor jedem Upload ist eine Bestätigung Pflicht, dass die Beteiligten informiert wurden bzw. eingewilligt haben.
- Die Bestätigung wird mit Benutzer und Zeitpunkt in `meta.json` gespeichert (`legal_basis`).
- Im exportierten Protokoll steht sie als Zeile „Information/Einwilligung“.
- Ein Vorschlag für eine Ansage zu Beginn der Aufnahme steht im Benutzerhandbuch, Abschnitt 0.

**Weitere Hinweise für das Verzeichnis von Verarbeitungstätigkeiten / die DSFA:**

- Keine Übermittlung an Dritte, keine Cloud-Dienste, keine Drittlandübermittlung.
- Verschlüsselung ruhender Daten: über das Dateisystem des Hosts (z. B. LUKS/BitLocker) lösen.
- Zugriffsprotokolle: Apache-Access-Log im Container (`docker compose logs web`); ein fachliches Audit-Log ist noch nicht umgesetzt.
- Betroffene über die Aufzeichnung und Transkription informieren (Geschäftsordnung, Hinweis zu Sitzungsbeginn).
- Personalvertretung bei Einsatz für Dienstberatungen beteiligen.

## 8. Backup und Wiederherstellung

Zu sichern ist nur das Verzeichnis `data/` (sowie Ihre `.env`). Die Modelle im Volume `models` können jederzeit neu geladen werden.

```bash
docker compose stop
tar czf kanzlist-backup-$(date +%F).tgz data .env
docker compose start
```

Wiederherstellen: Archiv im Projektverzeichnis entpacken, `docker compose up -d`.

## 9. Update

```bash
git pull
docker compose up -d --build
```

Daten, Benutzer und Modelle bleiben erhalten. Das Datenformat in `data/jobs` ist mit früheren Versionen kompatibel.

## 10. Fehlersuche

| Problem | Lösung |
| --- | --- |
| Job bleibt auf „Wartet“ | `docker compose logs -f worker` prüfen; läuft der Worker? GPU erreichbar? |
| `CUDA out of memory` | `BATCH_SIZE` auf 8 oder 4 senken, oder `WHISPER_MODEL=large-v3-turbo` |
| Alles „Sprecher 1“ | `HF_TOKEN` fehlt oder die pyannote-Bedingungen wurden nicht akzeptiert (Worker-Log) |
| „Die Datei ist größer als erlaubt“ | Limit ist 2 GB; am Reverse Proxy `client_max_body_size` prüfen |
| Login-Seite sagt „kein Benutzer angelegt“ | Abschnitt 3: `app:user:add` |
| Nach Login sofort wieder abgemeldet | Hinter HTTPS-Proxy ohne `TRUSTED_PROXIES`; Variable setzen |
| Rechte-Fehler in `data/` | `docker compose restart web` (der Start setzt die Rechte neu) |
| Web-Fehler 500 | `docker compose logs web` |

Hängengebliebene Jobs (z. B. nach Stromausfall) reiht der Worker beim Neustart automatisch wieder ein.

## 11. Entwicklung ohne Docker

Voraussetzungen: PHP ≥ 8.2 mit `zip`, `mbstring`, `intl` (empfohlen), Composer.

```bash
cd web
composer install
echo "APP_ENV=dev" > .env.local
php bin/console app:user:add dev
php -S 127.0.0.1:8099 -t public public/index.php
```

Daten landen in `../data`. Ohne laufenden Worker bleiben Uploads auf „Wartet“. Den Worker kann man separat mit
`docker compose up -d worker` starten; er teilt sich `./data` mit der lokalen Web-Anwendung.

Code-Struktur der Web-Anwendung:

```text
web/src/Controller/   JobController (Seiten, Upload, Export), ApiController (Status, Speichern), SecurityController
web/src/Job/          JobStore: dateibasierte Ablage, gemeinsames Format mit dem Worker
web/src/Export/       Exporter (md, txt, html, srt, vtt, json), DocxWriter (Word ohne Fremdbibliothek)
web/src/Security/     Benutzer aus data/config/users.json
web/src/Command/      app:user:add, app:user:list, app:jobs:purge
web/src/EventSubscriber/  Sicherheits-Header (CSP), automatische Löschfrist
web/templates/        Twig-Templates
web/public/assets/    eigenes CSS/JavaScript (ohne Build-Schritt)
web/public/assets/vendor/tabler/  Tabler 1.8.2 (MIT), lokale Kopie – kein CDN
web/templates/_icons.html.twig    Tabler Icons (MIT) als eingebettetes SVG
```
