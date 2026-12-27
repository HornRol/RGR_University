#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077
[[ -f .env ]] || cp .env.example .env
chmod 600 .env
while IFS= read -r default || [[ -n "$default" ]]; do
  [[ "$default" =~ ^[A-Z_]+= ]] || continue
  key="${default%%=*}"
  grep -q "^$key=" .env || printf "\n%s\n" "$default" >> .env
done < .env.example
chmod 600 .env
tmp=$(mktemp .env.tmp.XXXXXX)
trap 'rm -f "$tmp"' EXIT
while IFS= read -r line || [[ -n "$line" ]]; do
  case "$line" in
    DB_PASSWORD=CHANGE_ME|DB_ROOT_PASSWORD=CHANGE_ME|BACKUP_PASSWORD=CHANGE_ME|ADMIN_PASSWORD=CHANGE_ME)
      printf '%s=%s\n' "${line%%=*}" "$(od -An -N24 -tx1 /dev/urandom | tr -d '[:space:]')" ;;
    *) printf '%s\n' "$line" ;;
  esac
done < .env > "$tmp"
mv "$tmp" .env
chmod 600 .env
echo "Локальні секрети підготовлено. ADMIN_LOGIN та ADMIN_PASSWORD — у .env."
