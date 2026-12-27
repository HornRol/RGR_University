<?php

require_once __DIR__ . '/../../helper_log.php';

[$id_student, $id_schedule, $is_present, $description, $options] = filter_data(true);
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
        <main>
            <a class="close" href="/attendance/table/html/attendance.php" aria-label="Закрити">×</a>
            <h1>Відвідуваність · Фільтрація</h1>

            <form method="GET" action="/attendance/table/html/attendance.php">
                <input type="hidden" name="type" value="filter">

                <label>ID
                    <input name="id_attendance" type="number" value="<?= h($id_attendance) ?>">
                </label>

                <label>Студент
                    <select name="id_student">
                        <option value="">Усі</option>
                        <?= render_options($options['ID_student']) ?>
                    </select>
                </label>

                <label>Заняття
                    <select name="id_schedule">
                        <option value="">Усі</option>
                        <?= render_options($options['ID_schedule']) ?>
                    </select>
                </label>

                <label>Присутність
                    <select name="is_present">
                        <option value="">Усі</option>
                        <option value="1" <?= (string)($is_present) === '1' ? 'selected' : '' ?>>Присутній</option>
                        <option value="0" <?= (string)($is_present) === '0' ? 'selected' : '' ?>>Відсутній</option>
                    </select>
                </label>

                <label>Опис
                    <input name="description" type="text" value="<?= h($description) ?>">
                </label>
                <button type="submit">Фільтрувати</button>
                <a href="/attendance/table/html/attendance.php">Скинути фільтри</a>
            </form>
        </main>
    </body>
</html>
