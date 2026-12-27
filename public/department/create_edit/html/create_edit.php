<?php

require_once __DIR__ . '/../../helper_log.php';

[$record, $messages, $method, $editing, $creating] = form_state('/department/table/html/department.php');

require __DIR__ . '/../log/log_edit.php';
require __DIR__ . '/../log/log_create.php';

[$notFound, $options] = form_options($record);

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
        <main>
            <a class="close" href="/department/table/html/department.php" aria-label="Закрити">×</a>
            <h1>Департаменти · <?= $editing ? 'Редагування' : 'Створення' ?></h1>
            <?php message_out($messages); ?>
            <?php if ($notFound): ?>
                <a href="/department/table/html/department.php">Повернутися до таблиці</a>
            <?php else: ?>
                <form method="post" action="create_edit.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="type" value="<?= $editing ? 'edit' : 'create' ?>">
                    <?php if ($editing): ?>
                        <input type="hidden" name="id_department[]" value="<?= h((string)$id) ?>">
                    <?php endif; ?>

                    <label>Назва
                        <input name="name" type="text" value="<?= h($record['name'] ?? '') ?>" required maxlength="150">
                        <?php message_out($messages, 'name'); ?>
                    </label>

                    <label>Опис
                        <textarea name="description" rows="3"><?= h($record['description'] ?? '') ?></textarea>
                        <?php message_out($messages, 'description'); ?>
                    </label>
                    <button type="submit"><?= $editing ? 'Зберегти зміни' : 'Створити' ?></button>
                    <a href="/department/table/html/department.php">Скасувати</a>
                </form>
            <?php endif; ?>
        </main>
    </body>
</html>
