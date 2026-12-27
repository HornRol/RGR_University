<?php

require __DIR__ . '/../log/log_table.php';
require_once __DIR__ . '/../../../../src/html/helper_html.php';
?>
<!DOCTYPE html>
<html lang="uk">
    <head>
        <meta charset="UTF-8">
        <title>Розклад</title>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="stylesheet" href="../css/style.css">
    </head>
    <body>
        <?php require __DIR__ . '/../../../../src/html/header.php'; ?>
        <main>
            <div class="toolbar">
                <h1>Розклад</h1>
                <?php if ($isAdmin): ?>
                    <a href="/schedule/filter/html/filter.php">Фільтрація</a>
                <?php endif; ?>
            </div>
            <?php message_out($messages); ?>
            <?php if ($show_delete): ?>
                <dialog open aria-labelledby="confirm">
                    <h2 id="confirm">Видалити вибрані записи (<?= count($selected) ?>)?</h2>
                    <ul>
                        <?php foreach ($selected as $row): ?>
                            <li><?= h((string)$row['group_label']) ?> · <?= h((string)$row['subject_name']) ?> · <?= h((string)$row['teacher_name']) ?> · <?= h((string)$row['lesson_date']) ?> · <?= h((string)$row['lesson_time']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <p>Цю дію неможливо скасувати. Також видаляються відвідування та оцінки цих занять.</p>

                    <form method="POST" action="/schedule/table/html/schedule.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="confirmation" value="<?= h($confirmation) ?>">
                        <a href="/schedule/table/html/schedule.php">Скасувати</a>
                        <button class="danger" name="type" value="delete">Підтвердити видалення</button>
                    </form>
                </dialog>
            <?php else: ?>
                <form id="selection" method="get" action="/schedule/table/html/schedule.php">
                    <table>
                        <tr>
                            <?php if ($canEdit): ?>
                                <th>Вибір</th>
                            <?php endif; ?>
                            <th>№</th>
                            <?php foreach ($columns as $label): ?>
                                <th><?= h($label) ?></th>
                            <?php endforeach; ?>
                        </tr>
                        <?php if (empty($schedules)): ?>
                            <tr>
                                <td colspan="<?= count($columns) + ($canEdit ? 2 : 1) ?>">Записів не знайдено</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($schedules as $i => $row): ?>
                                <tr>
                                    <?php if ($canEdit): ?>
                                        <td><input type="checkbox" id="row-<?= $i ?>" name="selected_id[]" value="<?= (int)$row['ID_schedule'] ?>"></td>
                                    <?php endif; ?>
                                    <td><?= ($page - 1) * $schedule_list + $i + 1 ?></td>
                                    <?php foreach ($columns as $field => $label): ?>
                                        <td>
                                            <?php if ($canEdit): ?>
                                                <label for="row-<?= $i ?>"><?= h((string)($row[$field] ?? '')) ?></label>
                                            <?php else: ?>
                                                <span><?= h((string)($row[$field] ?? '')) ?></span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </table>
                </form>

                <?php require __DIR__ . '/../../../../src/html/footer.php'; ?>
            <?php endif; ?>
        </main>
    </body>
</html>
