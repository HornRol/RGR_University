<?php

declare(strict_types=1);

if (PHP_SAPI === 'cli') {
    return;
}

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'lifetime' => 0, 'path' => '/', 'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax'
]);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('APP_BOOTSTRAPPED', true);
require_once __DIR__ . '/helper_log.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
csrf_token_check();

$filename = realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: '';
$root = realpath('/var/www/html');

if (!$root || !str_starts_with($filename, $root . '/')) {
    forbidden();
}

$route = substr($filename, strlen($root));
$user = current_user();
$isAdmin = $user && $user['role'] === 'admin';
$isTeacher = $user && $user['role'] === 'teacher' && !empty($user['ID_teacher']);
$isStudent = $user && $user['role'] === 'student' && !empty($user['ID_student']);

if (in_array($route, ['/login/html/login.php', '/register/html/register.php'], true)) {
    return;
}

if (!$user) {
    redirect('/login/html/login.php');
}

if (in_array($route, ['/general/home/html/index.php', '/login/log/logout.php'], true)) {
    return;
}

$module = explode('/', $route)[1];
$canEdit = $isAdmin || ($isTeacher && in_array($module, ['attendance', 'grades'], true));
$canDelete = $isAdmin || ($isTeacher && $module === 'grades');

if (!$isAdmin) {
    if (!$isTeacher && !$isStudent) {
        forbidden();
    }

    $studyPages = [
        '/schedule/table/html/schedule.php',
        '/attendance/table/html/attendance.php',
        '/grades/table/html/grades.php'
    ];

    if ($canEdit && in_array($route, [
        '/attendance/create_edit/html/create_edit.php',
        '/grades/create_edit/html/create_edit.php'
    ], true)) {
        return;
    }

    if (!in_array($route, $studyPages, true)) {
        forbidden();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$canDelete) {
        forbidden();
    }

    return;
}

if (in_array($route, ['/accounts/html/accounts.php', '/general/reports/html/reports.php'], true)) {
    return;
}

$sections = [
    'student', 'group', 'specialty', 'department', 'specialty_department',
    'lecturer', 'subject', 'schedule', 'attendance', 'grades'
];

foreach ($sections as $section) {
    $pages = [
        "/$section/table/html/$section.php",
        "/$section/create_edit/html/create_edit.php",
        "/$section/filter/html/filter.php"
    ];

    if (in_array($route, $pages, true)) {
        return;
    }
}

forbidden();
