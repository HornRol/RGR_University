<?php

require __DIR__ . '/../log/log_login.php';
require_once __DIR__ . '/../../../src/html/helper_html.php';

$pageCss = '/login/css/style.css';
require __DIR__ . '/../../../src/html/page_start.php';
?>
<?php if ($error): ?>
    <p class="notice error"><?= h($error) ?></p>
<?php endif; ?>

<form method="post">
    <?= csrf_field() ?>

    <label>Логін
        <input name="login" required maxlength="64" autocomplete="username">
    </label>

    <label>Пароль
        <input name="password" type="password" required autocomplete="current-password">
    </label>
    <button>Увійти</button>
</form>
<p>
    <a href="/register/html/register.php">Зареєструватися</a>
</p>

</main>
</body>
</html>
