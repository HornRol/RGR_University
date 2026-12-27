#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
umask 077
BACKUP_DIR=./backups
KEEP_DAYS="${KEEP_DAYS:-7}"
[[ "$KEEP_DAYS" =~ ^[0-9]+$ ]] || exit 1
mkdir -p "$BACKUP_DIR"
DB=$(docker compose exec -T db sh -c 'printf "%s" "$MYSQL_DATABASE"')
[[ "$DB" =~ ^[A-Za-z0-9_]+$ ]] || {
    echo "Invalid DB" >&2
    exit 1
}
FILE="$BACKUP_DIR/${DB}_$(date +%F_%H%M%S)_$$.sql.gz"
TEMP="$FILE.partial"
trap 'rm -f "$TEMP"' EXIT
docker compose exec -T db sh -c 'export MYSQL_PWD="$BACKUP_PASSWORD"; exec mysqldump -u rgr_backup --single-transaction --skip-lock-tables --no-tablespaces --set-gtid-purged=OFF --default-character-set=utf8mb4 "$MYSQL_DATABASE"' | gzip > "$TEMP"
gzip -t "$TEMP"
mv "$TEMP" "$FILE"
echo "OK $FILE"
find "$BACKUP_DIR" -maxdepth 1 -type f -name "${DB}_*.sql.gz" -mtime +"$KEEP_DAYS" -print -delete
