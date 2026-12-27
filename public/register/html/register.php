<?php

require __DIR__ . '/../log/log_register.php';
require_once __DIR__ . '/../../../src/html/helper_html.php';

$pageCss = '/register/css/style.css';
require __DIR__ . '/../../../src/html/page_start.php';
?>
<form method="post">
    <?= csrf_field() ?>

    <label>Логін
        <input name="login" value="<?= h($login ?? '') ?>" required maxlength="64" autocomplete="username">
    </label>
    <?php foreach ($messages as $msg): ?>
        <?php if ($msg['field'] === 'login'): ?>
            <p class="notice error"><?= h($msg['text']) ?></p>
        <?php endif; ?>
    <?php endforeach; ?>
    <p id="password-rule">Від 12 до 72 символів.</p>

    <label>Пароль
        <input
            name="password"
            type="password"
            required aria-describedby="password-rule"
            autocomplete="new-password">
    </label>
    <?php foreach ($messages as $msg): ?>
        <?php if ($msg['field'] === 'password'): ?>
            <p class="notice error"><?= h($msg['text']) ?></p>
        <?php endif; ?>
    <?php endforeach; ?>

    <label>Підтвердження
        <input name="confirm" type="password" required autocomplete="new-password">
    </label>
    <?php foreach ($messages as $msg): ?>
        <?php if ($msg['field'] === 'confirm'): ?>
            <p class="notice error"><?= h($msg['text']) ?></p>
        <?php endif; ?>
    <?php endforeach; ?>
    <button>Створити обліковий запис</button>
</form>
<p class="muted">Після реєстрації доступу до навчальних даних немає, доки адміністратор не призначить роль.</p>
<p>
    <a href="/login/html/login.php">Повернутися до входу</a>
</p>

</main>
</body>
</html>
