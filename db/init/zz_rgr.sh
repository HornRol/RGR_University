#!/usr/bin/env bash
(
set -euo pipefail
db="${MYSQL_DATABASE:?MYSQL_DATABASE required}"
[[ "$db" =~ ^[A-Za-z0-9_]+$ ]] || { echo "Invalid database name" >&2; exit 1; }
for secret in "${DB_PASSWORD:?}" "${BACKUP_PASSWORD:?}"; do
  [[ "$secret" =~ ^[A-Za-z0-9_.@!#-]{16,128}$ && "$secret" != CHANGE_ME ]] || { echo "Generate local passwords before starting" >&2; exit 1; }
done
export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"
mysql -uroot "$db" <<SQL
CREATE TABLE IF NOT EXISTS APP_USERS (
    ID_user INT AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(64) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('pending','admin','teacher','student') NOT NULL DEFAULT 'pending',
    ID_teacher INT NULL UNIQUE,
    ID_student INT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ID_teacher) REFERENCES TEACHER(ID_teacher) ON DELETE SET NULL,
    FOREIGN KEY (ID_student) REFERENCES STUDENT(ID_student) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'rgr_app'@'%' IDENTIFIED BY '${DB_PASSWORD}';
ALTER USER 'rgr_app'@'%' IDENTIFIED BY '${DB_PASSWORD}';
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'rgr_app'@'%';
CREATE ROLE IF NOT EXISTS 'rgr_app_rw'@'%';
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'rgr_app_rw'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON \`$db\`.* TO 'rgr_app_rw'@'%';
GRANT 'rgr_app_rw'@'%' TO 'rgr_app'@'%';
SET DEFAULT ROLE 'rgr_app_rw'@'%' TO 'rgr_app'@'%';
CREATE USER IF NOT EXISTS 'rgr_backup'@'%' IDENTIFIED BY '${BACKUP_PASSWORD}';
ALTER USER 'rgr_backup'@'%' IDENTIFIED BY '${BACKUP_PASSWORD}';
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'rgr_backup'@'%';
CREATE ROLE IF NOT EXISTS 'rgr_backup_read'@'%';
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'rgr_backup_read'@'%';
GRANT SELECT, SHOW VIEW, TRIGGER ON \`$db\`.* TO 'rgr_backup_read'@'%';
GRANT 'rgr_backup_read'@'%' TO 'rgr_backup'@'%';
SET DEFAULT ROLE 'rgr_backup_read'@'%' TO 'rgr_backup'@'%';
SQL
)
