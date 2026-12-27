<?php

require_once __DIR__ . '/../../helper_log.php';

[$id_specialty, $specialty_code, $name, $description, $options] = filter_data(true);
require_once __DIR__ . '/../../../../src/html/helper_html.php';
?>
<!DOCTYPE html>
<html lang="uk">
    <head>
        <meta charset="UTF-8">
        <title>Спеціальності</title>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="stylesheet" href="../css/style.css">
    </head>
    <body>
        <main>
            <a class="close" href="/specialty/table/html/specialty.php" aria-label="Закрити">×</a>
            <h1>Спеціальності · Фільтрація</h1>

            <form method="GET" action="/specialty/table/html/specialty.php">
                <input type="hidden" name="type" value="filter">

                <label>Спеціальність
                    <select name="id_specialty">
                        <option value="">Усі</option>
                        <?= render_options($options['ID_specialty']) ?>
                    </select>
                </label>

                <label>Код спеціальності
                    <input name="specialty_code" type="text" value="<?= h($specialty_code) ?>" maxlength="3">
                </label>

                <label>Назва
                    <input name="name" type="text" value="<?= h($name) ?>" maxlength="200">
                </label>

                <label>Опис
                    <input name="description" type="text" value="<?= h($description) ?>">
                </label>
                <button type="submit">Фільтрувати</button>
                <a href="/specialty/table/html/specialty.php">Скинути фільтри</a>
            </form>
        </main>
    </body>
</html>
