<?php

require __DIR__ . '/../log/log_table.php';
require_once __DIR__ . '/../../../../src/html/helper_html.php';
?>
<!DOCTYPE html>
<html lang="uk">
    <head>
        <meta charset="UTF-8">
        <title>Відвідуваність</title>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="stylesheet" href="../css/style.css">
    </head>
    <body>
        <?php require __DIR__ . '/../../../../src/html/header.php'; ?>
        <main>
            <div class="toolbar">
                <h1>Відвідуваність</h1>
                <?php if ($isAdmin): ?>
                    <a href="/attendance/filter/html/filter.php">Фільтрація</a>
                <?php endif; ?>
            </div>
            <?php message_out($messages); ?>
            <?php if ($show_delete): ?>
                <dialog open aria-labelledby="confirm">
                    <h2 id="confirm">Видалити вибрані записи (<?= count($selected) ?>)?</h2>
                    <ul>
                        <?php foreach ($selected as $row): ?>
                            <li><?= h((string)$row['student_name']) ?> · <?= h((string)$row['lesson_name']) ?> · <?= h((string)$row['presence_name']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <p>Цю дію неможливо скасувати. За наявності оцінок видалення буде скасоване.</p>

                    <form method="POST" action="/attendance/table/html/attendance.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="confirmation" value="<?= h($confirmation) ?>">
                        <a href="/attendance/table/html/attendance.php">Скасувати</a>
                        <button class="danger" name="type" value="delete">Підтвердити видалення</button>
                    </form>
                </dialog>
            <?php else: ?>
                <form id="selection" method="get" action="/attendance/table/html/attendance.php">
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
                        <?php if (empty($attendance)): ?>
                            <tr>
                                <td colspan="<?= count($columns) + ($canEdit ? 2 : 1) ?>">Записів не знайдено</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($attendance as $i => $row): ?>
                                <tr>
                                    <?php if ($canEdit): ?>
                                        <td><input type="checkbox" id="row-<?= $i ?>" name="selected_id[]" value="<?= (int)$row['ID_attendance'] ?>"></td>
                                    <?php endif; ?>
                                    <td><?= ($page - 1) * $attendance_list + $i + 1 ?></td>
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
