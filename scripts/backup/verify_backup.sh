#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
umask 077
DB=$(docker compose exec -T db sh -c 'printf "%s" "$MYSQL_DATABASE"')
[[ "$DB" =~ ^[A-Za-z0-9_]+$ ]] || exit 1
ARCHIVE="${1:-}"
if [[ -z "$ARCHIVE" ]]; then
  ARCHIVE=$(find ./backups -maxdepth 1 -type f -name "${DB}_*.sql.gz" -printf '%T@ %p\n' | sort -nr | sed -n '1s/^[^ ]* //p')
fi
[[ -f "$ARCHIVE" && "$(realpath "$ARCHIVE")" == "$(realpath ./backups)/"* ]] || {
    echo "Choose a local backup made by backup.sh" >&2
    exit 1
}
gzip -t "$ARCHIVE"
VERIFY_DB="rgr_verify_$(date +%s)_$$"

run_sql() {
  docker compose exec -T db sh -c 'export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"; exec mysql -uroot -N -B -e "$1"' _ "$1" </dev/null
}

run_sql "CREATE DATABASE \`$VERIFY_DB\` CHARACTER SET utf8mb4;"

cleanup() {
  run_sql "DROP DATABASE \`$VERIFY_DB\`;" >/dev/null
}

trap cleanup EXIT
gzip -dc "$ARCHIVE" | docker compose exec -T db sh -c 'export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"; exec mysql -uroot "$1"' _ "$VERIFY_DB"
tables=$(run_sql "SELECT table_name FROM information_schema.tables WHERE table_schema='$DB' AND table_type='BASE TABLE' ORDER BY table_name")
[[ -n "$tables" ]] || {
    echo "No tables" >&2
    exit 1
}
failed=0
printf '%-23s %10s %10s %s\n' TABLE ORIGINAL RESTORED RESULT
while IFS= read -r t; do
  [[ "$t" =~ ^[A-Za-z0-9_]+$ ]] || exit 1
  original=$(run_sql "SELECT COUNT(*) FROM \`$DB\`.\`$t\`;")
  if restored=$(run_sql "SELECT COUNT(*) FROM \`$VERIFY_DB\`.\`$t\`;") && [[ "$restored" == "$original" ]]; then
    result=OK
  else
    result=MISMATCH
    failed=1
  fi
  printf '%-23s %10s %10s %s\n' "$t" "$original" "${restored:-MISSING}" "$result"
done <<< "$tables"
[[ "$failed" == 0 ]] || {
    echo "Розбіжності: перевірте, чи змінювалися дані після створення копії." >&2
    exit 1
}
echo "Копію відновлено; кількість записів у таблицях збігається."
