<?php

require_once __DIR__ . '/../../helper_log.php';

[
    $id_teacher,
    $last_name,
    $first_name,
    $patronymic,
    $birth_date,
    $phone,
    $email,
    $position,
    $id_department,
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
        <title>Викладачі</title>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="stylesheet" href="../css/style.css">
    </head>
    <body>
        <main>
            <a class="close" href="/lecturer/table/html/lecturer.php" aria-label="Закрити">×</a>
            <h1>Викладачі · Фільтрація</h1>

            <form method="GET" action="/lecturer/table/html/lecturer.php">
                <input type="hidden" name="type" value="filter">

                <label>ID
                    <input name="id_teacher" type="number" value="<?= h($id_teacher) ?>">
                </label>

                <label>Прізвище
                    <input name="last_name" type="text" value="<?= h($last_name) ?>" maxlength="100">
                </label>

                <label>Ім’я
                    <input name="first_name" type="text" value="<?= h($first_name) ?>" maxlength="100">
                </label>

                <label>По батькові
                    <input name="patronymic" type="text" value="<?= h($patronymic) ?>" maxlength="100">
                </label>

                <label>Дата народження
                    <input name="birth_date" type="date" value="<?= h($birth_date) ?>">
                </label>

                <label>Телефон
                    <input name="phone" type="text" value="<?= h($phone) ?>" maxlength="20">
                </label>

                <label>Електронна пошта
                    <input name="email" type="text" value="<?= h($email) ?>" maxlength="150">
                </label>

                <label>Посада
                    <input name="position" type="text" value="<?= h($position) ?>" maxlength="100">
                </label>

                <label>Департамент
                    <select name="id_department">
                        <option value="">Усі</option>
                        <?= render_options($options['ID_department']) ?>
                    </select>
                </label>

                <label>Статус
                    <input name="status" type="text" value="<?= h($status) ?>" maxlength="30">
                </label>

                <label>Опис
                    <input name="description" type="text" value="<?= h($description) ?>">
                </label>
                <button type="submit">Фільтрувати</button>
                <a href="/lecturer/table/html/lecturer.php">Скинути фільтри</a>
            </form>
        </main>
    </body>
</html>
