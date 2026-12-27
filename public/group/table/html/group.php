<?php

require __DIR__ . '/../log/log_table.php';
require_once __DIR__ . '/../../../../src/html/helper_html.php';
?>
<!DOCTYPE html>
<html lang="uk">
    <head>
        <meta charset="UTF-8">
        <title>Групи</title>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="stylesheet" href="../css/style.css">
    </head>
    <body>
        <?php require_once __DIR__ . '/../../../../src/html/header.php'; ?>
        <main>
            <div class="toolbar">
                <h1>Групи</h1>
                <a href="/group/filter/html/filter.php">Фільтрація</a>
            </div>
            <?php message_out($messages); ?>
            <?php if ($show_delete): ?>
                <dialog open aria-labelledby="confirm">
                    <h2 id="confirm">Видалити вибрані записи (<?= count($selected) ?>)?</h2>
                    <ul>
                        <?php foreach ($selected as $row): ?>
                            <li><?= h((string)$row['group_name']) ?> · <?= h((string)$row['specialty_name']) ?> · <?= h((string)$row['enrollment_year']) ?> · <?= h((string)$row['comment']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <p>Цю дію неможливо скасувати. Видаляються студенти групи, їхні відвідування й оцінки. Заняття залишаються без групи.</p>

                    <form method="POST" action="/group/table/html/group.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="confirmation" value="<?= h($confirmation) ?>">
                        <a href="/group/table/html/group.php">Скасувати</a>
                        <button class="danger" name="type" value="delete">Підтвердити видалення</button>
                    </form>
                </dialog>
            <?php else: ?>
                <form id="selection" method="GET" action="/group/table/html/group.php">
                    <table>
                        <tr>
                            <th>Вибір</th>
                            <th>Назва групи</th>
                            <th>Спеціальність</th>
                            <th>Рік вступу</th>
                            <th>Коментар</th>
                            <th>Розклад</th>
                        </tr>
                        <?php if (empty($groups)): ?>
                            <tr>
                                <td colspan="6">Записів не знайдено</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($groups as $i => $group): ?>
                                <tr>
                                    <td><input type="checkbox" id="row-<?= $i ?>" name="selected_id[]" value="<?= h((string)$group['ID_group']) ?>"></td>
                                    <?php foreach (['group_name', 'specialty_name', 'enrollment_year', 'comment'] as $field): ?>
                                        <td><label for="row-<?= $i ?>"><?= h((string)($group[$field] ?? '')) ?></label></td>
                                    <?php endforeach; ?>
                                    <td><a href="/schedule/table/html/schedule.php?type=filter&amp;ID_group=<?= rawurlencode((string)$group['ID_group']) ?>">Розклад групи</a></td>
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
