<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../src/helper_log.php';

if ($user) {
    redirect('/');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = is_string($_POST['login'] ?? null) ? trim($_POST['login']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $recent = array_values(array_filter($_SESSION['login_attempts'] ?? [], fn($t) => $t > time() - 60));

    if (count($recent) >= 5) {
        $error = 'Забагато спроб. Зачекайте хвилину.';
    } elseif (strlen($login) <= 64
        && mb_check_encoding($password, 'UTF-8')
        && mb_strlen($password, 'UTF-8') <= 72) {
        $stmt = db()->prepare('SELECT ID_user,password_hash FROM APP_USERS WHERE login = ?');
        $stmt->execute([$login]);
        $account = $stmt->fetch();
        $hash = $account['password_hash'] ?? password_hash('invalid-placeholder', PASSWORD_DEFAULT);
        $legacy = password_get_info($hash)['algoName'] === 'bcrypt';

        if ((!$legacy
            || strlen($password) <= 72)
            && password_verify($password, $hash)
            && $account) {
            session_regenerate_id(true);
            $_SESSION = ['uid' => (int)$account['ID_user']];
            redirect('/');
        }

        $recent[] = time();
        $_SESSION['login_attempts'] = $recent;
        $error = 'Неправильний логін або пароль.';
    } else {
        $error = 'Неправильний логін або пароль.';
    }
}

$title = 'Вхід до системи';

$notices = take_flash();
