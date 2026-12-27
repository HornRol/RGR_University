<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$login = getenv('ADMIN_LOGIN') ?: 'admin';
$password = getenv('ADMIN_PASSWORD') ?: '';

if (!preg_match('/\A[a-zA-Z0-9_.-]{3,64}\z/', $login) ||
    !mb_check_encoding($password, 'UTF-8') || mb_strlen($password, 'UTF-8') < 12 || mb_strlen($password, 'UTF-8') > 72 || $password === 'CHANGE_ME') {
    fwrite(STDERR, "Set a local ADMIN_LOGIN and ADMIN_PASSWORD in .env\n");
    exit(1);
}

$stmt = db()->prepare('SELECT role FROM APP_USERS WHERE login = ?');
$stmt->execute([$login]);
$role = $stmt->fetchColumn();

if ($role === false) {
    $stmt = db()->prepare("INSERT INTO APP_USERS(login,password_hash,role) VALUES (?,?,'admin')");
    $stmt->execute([$login, password_hash($password, PASSWORD_ARGON2ID)]);
    echo "Initial administrator created.\n";
} elseif ($role !== 'admin') {
    fwrite(STDERR, "ADMIN_LOGIN already exists and is not an administrator. Choose another login.\n");
    exit(1);
} else {
    echo "Administrator already exists; password unchanged.\n";
}
