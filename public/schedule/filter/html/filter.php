<?php

require_once __DIR__ . '/../../helper_log.php';

[
    $ID_group,
    $ID_subject,
    $id_teacher,
    $lesson_date,
    $lesson_time,
    $lesson_type,
    $classroom,
    $link,
    $status,
    $description,
    $options
] = filter_data(true);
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
        <main>
            <a class="close" href="/schedule/table/html/schedule.php" aria-label="Закрити">×</a>
            <h1>Розклад · Фільтрація</h1>

            <form method="GET" action="/schedule/table/html/schedule.php">
                <input type="hidden" name="type" value="filter">

                <label>Група
                    <select name="ID_group">
                        <option value="">Усі</option>
                        <?= render_options($options['ID_group']) ?>
                    </select>
                </label>

                <label>Предмет
                    <select name="ID_subject">
                        <option value="">Усі</option>
                        <?= render_options($options['ID_subject']) ?>
                    </select>
                </label>

                <label>Викладач
                    <select name="id_teacher">
                        <option value="">Усі</option>
                        <?= render_options($options['ID_teacher']) ?>
                    </select>
                </label>

                <label>Дата заняття
                    <input name="lesson_date" type="date" value="<?= h($lesson_date) ?>">
                </label>

                <label>Час заняття
                    <input name="lesson_time" type="time" value="<?= h($lesson_time) ?>" step="1">
                </label>

                <label>Тип заняття
                    <input name="lesson_type" type="text" value="<?= h($lesson_type) ?>" maxlength="30">
                </label>

                <label>Аудиторія
                    <input name="classroom" type="text" value="<?= h($classroom) ?>" maxlength="50">
                </label>

                <label>Посилання
                    <input name="link" type="text" value="<?= h($link) ?>" maxlength="500">
                </label>

                <label>Статус
                    <input name="status" type="text" value="<?= h($status) ?>" maxlength="30">
                </label>

                <label>Опис
                    <input name="description" type="text" value="<?= h($description) ?>">
                </label>
                <button type="submit">Фільтрувати</button>
                <a href="/schedule/table/html/schedule.php">Скинути фільтри</a>
            </form>
        </main>
    </body>
</html>
