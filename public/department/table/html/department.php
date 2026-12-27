<?php

require __DIR__ . '/../log/log_table.php';
require_once __DIR__ . '/../../../../src/html/helper_html.php';
?>
<!DOCTYPE html>
<html lang="uk">
    <head>
        <meta charset="UTF-8">
        <title>Департаменти</title>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="stylesheet" href="../css/style.css">
    </head>
    <body>
        <?php require_once __DIR__ . '/../../../../src/html/header.php'; ?>
        <main>
            <div class="toolbar">
                <h1>Департаменти</h1>
                <a href="/department/filter/html/filter.php">Фільтрація</a>
            </div>
            <?php message_out($messages); ?>
            <?php if ($show_delete): ?>
                <dialog open aria-labelledby="confirm">
                    <h2 id="confirm">Видалити вибрані записи (<?= count($selected) ?>)?</h2>
                    <ul>
                        <?php foreach ($selected as $row): ?>
                            <li><?= h((string)$row['name']) ?> · <?= h((string)$row['description']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <p>Цю дію неможливо скасувати. Також видаляються зв’язки зі спеціальностями, викладачі, їхні заняття, відвідування та оцінки.</p>

                    <form method="POST" action="/department/table/html/department.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="confirmation" value="<?= h($confirmation) ?>">
                        <a href="/department/table/html/department.php">Скасувати</a>
                        <button class="danger" name="type" value="delete">Підтвердити видалення</button>
                    </form>
                </dialog>
            <?php else: ?>
                <form id="selection" method="GET" action="/department/table/html/department.php">
                    <table>
                        <tr>
                            <th>Вибір</th>
                            <th>№</th>
                            <th>Назва</th>
                            <th>Опис</th>
                        </tr>
                        <?php if (empty($departments)): ?>
                            <tr>
                                <td colspan="4">Записів не знайдено</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($departments as $i => $department): ?>
                                <tr>
                                    <td><input type="checkbox" id="row-<?= $i ?>" name="selected_id[]" value="<?= h((string)$department['ID_department']) ?>"></td>
                                    <td><label for="row-<?= $i ?>" title="ID: <?= h((string)$department['ID_department']) ?>"><?= ($page - 1) * $department_list + $i + 1 ?></label></td>
                                    <?php foreach (['name', 'description'] as $field): ?>
                                        <td><label for="row-<?= $i ?>"><?= h((string)($department[$field] ?? '')) ?></label></td>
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
