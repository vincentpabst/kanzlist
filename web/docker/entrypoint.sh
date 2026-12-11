#!/bin/sh
# Kanzlist – Web-Container: Verzeichnisse und Geheimnis vorbereiten, dann Apache starten.
set -e
DATA_DIR="${DATA_DIR:-/data}"

mkdir -p "$DATA_DIR/jobs" "$DATA_DIR/config" "$DATA_DIR/sessions"
chown www-data:www-data "$DATA_DIR/jobs" "$DATA_DIR/config" "$DATA_DIR/sessions"
# jobs/ teilt sich die Web-Anwendung (www-data) mit dem Worker (root)
chmod 0777 "$DATA_DIR/jobs"
chmod 0770 "$DATA_DIR/config" "$DATA_DIR/sessions"

# APP_SECRET einmalig erzeugen und im Datenverzeichnis aufbewahren
if [ -z "$APP_SECRET" ]; then
  SECRET_FILE="$DATA_DIR/config/app_secret"
  if [ ! -s "$SECRET_FILE" ]; then
    (umask 077; od -An -N32 -tx1 /dev/urandom | tr -d ' \n' > "$SECRET_FILE")
    chown www-data:www-data "$SECRET_FILE"
  fi
  # .env.local gilt für Apache und für bin/console gleichermaßen
  printf 'APP_SECRET=%s\n' "$(cat "$SECRET_FILE")" > /var/www/app/.env.local
  chown www-data:www-data /var/www/app/.env.local
  chmod 0640 /var/www/app/.env.local
fi

exec "$@"
