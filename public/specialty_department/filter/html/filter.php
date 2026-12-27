<?php

require_once __DIR__ . '/../../helper_log.php';

[$id_specialty, $id_department, $description, $options] = filter_data(true);
require_once __DIR__ . '/../../../../src/html/helper_html.php';
?>
<!DOCTYPE html>
<html lang="uk">
    <head>
        <meta charset="UTF-8">
        <title>Спеціальності за департаментами</title>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="stylesheet" href="../css/style.css">
    </head>
    <body>
        <main>
            <a class="close" href="/specialty_department/table/html/specialty_department.php" aria-label="Закрити">×</a>
            <h1>Спеціальності за департаментами · Фільтрація</h1>

            <form method="GET" action="/specialty_department/table/html/specialty_department.php">
                <input type="hidden" name="type" value="filter">

                <label>Спеціальність
                    <select name="id_specialty">
                        <option value="">Усі</option>
                        <?= render_options($options['ID_specialty']) ?>
                    </select>
                </label>

                <label>Департамент
                    <select name="id_department">
                        <option value="">Усі</option>
                        <?= render_options($options['ID_department']) ?>
                    </select>
                </label>

                <label>Опис
                    <input name="description" type="text" value="<?= h($description) ?>">
                </label>
                <button type="submit">Фільтрувати</button>
                <a href="/specialty_department/table/html/specialty_department.php">Скинути фільтри</a>
            </form>
        </main>
    </body>
</html>
