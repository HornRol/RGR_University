<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../src/helper_log.php';

if ($user) {
    redirect('/');
}

$invalid = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = is_string($_POST['login'] ?? null) ? trim($_POST['login']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm = $_POST['confirm'] ?? '';

    if (!preg_match('/\A[a-zA-Z0-9_.-]{3,64}\z/', $login)) {
        flash('fail', 'Від 3 до 64 латинських літер, цифр, крапок, дефісів або підкреслень.', 'login');
        $invalid = true;
    }

    if (!mb_check_encoding($password, 'UTF-8')
        || mb_strlen($password, 'UTF-8') < 12
        || mb_strlen($password, 'UTF-8') > 72
        || str_contains($password, chr(0))) {
        flash('fail', 'Пароль має містити від 12 до 72 символів.', 'password');
        $invalid = true;
    }

    if ($password !== $confirm) {
        flash('fail', 'Паролі не збігаються.', 'confirm');
        $invalid = true;
    }

    if (!$invalid) {
        try {
            $stmt = db()->prepare("INSERT INTO APP_USERS (login,password_hash,role) VALUES (?,?,'pending')");
            $stmt->execute([$login, password_hash($password, PASSWORD_ARGON2ID)]);
            flash('success', 'Обліковий запис створено. Адміністратор має підтвердити вашу роль.');
            redirect('/login/html/login.php');
        } catch (PDOException $e) {
            flash('fail', (int)($e->errorInfo[1] ?? 0) === 1062 ? 'Такий логін уже використовується.' : 'Не вдалося зареєструватися.', 'login');
        }
    }

    $_SESSION['registration_login'] = mb_substr($login, 0, 64, 'UTF-8');
    redirect('/register/html/register.php');
}

$login = $_SESSION['registration_login'] ?? '';
unset($_SESSION['registration_login']);
$messages = take_flash();

$title = 'Реєстрація';

$notices = take_flash();
