<?php

require_once __DIR__ . '/../../helper_log.php';

[$id_department, $name, $description] = filter_data();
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
            <h1>Департаменти · Фільтрація</h1>

            <form method="GET" action="/department/table/html/department.php">
                <input type="hidden" name="type" value="filter">

                <label>ID
                    <input name="id_department" type="number" value="<?= h($id_department) ?>">
                </label>

                <label>Назва
                    <input name="name" type="text" value="<?= h($name) ?>" maxlength="150">
                </label>

                <label>Опис
                    <input name="description" type="text" value="<?= h($description) ?>">
                </label>
                <button type="submit">Фільтрувати</button>
                <a href="/department/table/html/department.php">Скинути фільтри</a>
            </form>
        </main>
    </body>
</html>
