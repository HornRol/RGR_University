<?php

require_once __DIR__ . '/../../helper_log.php';

[
    $first_name,
    $last_name,
    $patronymic,
    $birth_date,
    $phone,
    $email,
    $status,
    $ID_group,
    $description,
    $options
] = filter_data(true);
require_once __DIR__ . '/../../../../src/html/helper_html.php';
?>
<!DOCTYPE html>
<html lang="uk">
    <head>
        <meta charset="UTF-8">
        <title>Студенти</title>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="stylesheet" href="../css/style.css">
    </head>
    <body>
        <main>
            <a class="close" href="/student/table/html/student.php" aria-label="Закрити">×</a>
            <h1>Студенти · Фільтрація</h1>

            <form method="GET" action="/student/table/html/student.php">
                <input type="hidden" name="type" value="filter">

                <label>Прізвище
                    <input name="last_name" type="text" value="<?= h($last_name) ?>" maxlength="30">
                </label>

                <label>Ім’я
                    <input name="first_name" type="text" value="<?= h($first_name) ?>" maxlength="20">
                </label>

                <label>По батькові
                    <input name="patronymic" type="text" value="<?= h($patronymic) ?>" maxlength="30">
                </label>

                <label>Дата народження
                    <input name="birth_date" type="date" value="<?= h($birth_date) ?>">
                </label>

                <label>Телефон
                    <input name="phone" type="text" value="<?= h($phone) ?>" maxlength="20">
                </label>

                <label>Електронна пошта
                    <input name="email" type="text" value="<?= h($email) ?>" maxlength="50">
                </label>

                <label>Статус
                    <select name="status">
                        <option value="">Усі</option>
                        <?= render_options($options['status']) ?>
                    </select>
                </label>

                <label>Назва групи
                    <select name="ID_group">
                        <option value="">Усі</option>
                        <?= render_options($options['ID_group']) ?>
                    </select>
                </label>

                <label>Опис
                    <input name="description" type="text" value="<?= h($description) ?>">
                </label>
                <button type="submit">Фільтрувати</button>
                <a href="/student/table/html/student.php">Скинути фільтри</a>
            </form>
        </main>
    </body>
</html>
