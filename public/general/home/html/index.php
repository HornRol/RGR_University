<?php

require __DIR__ . '/../log/log_index.php';
require_once __DIR__ . '/../../../../src/html/helper_html.php';

$pageCss = '/general/home/css/style.css';
require __DIR__ . '/../../../../src/html/page_start.php';
?>
<p>Вітаємо, <?= h($user['login']) ?>. Ваша роль: <strong><?= h(role_label($user['role'])) ?></strong>.</p>
<?php if ($isAdmin): ?>
    <div class="stat-grid">
        <?php foreach ($statistics as $label => $count): ?>
            <article>
                <strong><?= $count ?></strong><?= h($label) ?>
            </article>
        <?php endforeach; ?>
    </div>
    <p>Користуйтеся наявними десятьма CRUD-розділами, звітами та керуванням обліковими записами.</p>
    <a class="btn" href="/general/reports/html/reports.php">Звіти та аналітика</a>
<?php elseif ($isTeacher || $isStudent): ?>
    <p>Доступні тільки дані, пов'язані з вашим навчальним профілем.</p>
    <a class="btn" href="/schedule/table/html/schedule.php">Мій розклад</a>
<?php else: ?>
    <p class="notice">Очікуйте підтвердження облікового запису адміністратором.</p>
<?php endif; ?>

</main>
</body>
</html>
