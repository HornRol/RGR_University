<?php

require_once __DIR__ . '/../../helper_log.php';

[$group_name, $id_specialty, $enrollment_year, $comment, $options] = filter_data(true);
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
        <main>
            <a class="close" href="/group/table/html/group.php" aria-label="Закрити">×</a>
            <h1>Групи · Фільтрація</h1>

            <form method="GET" action="/group/table/html/group.php">
                <input type="hidden" name="type" value="filter">

                <label>Назва групи
                    <input name="group_name" type="text" value="<?= h($group_name) ?>" maxlength="10">
                </label>

                <label>Спеціальність
                    <select name="id_specialty">
                        <option value="">Усі</option>
                        <?= render_options($options['ID_specialty']) ?>
                    </select>
                </label>

                <label>Рік вступу
                    <input name="enrollment_year" type="number" value="<?= h($enrollment_year) ?>">
                </label>

                <label>Коментар
                    <input name="comment" type="text" value="<?= h($comment) ?>">
                </label>
                <button type="submit">Фільтрувати</button>
                <a href="/group/table/html/group.php">Скинути фільтри</a>
            </form>
        </main>
    </body>
</html>
