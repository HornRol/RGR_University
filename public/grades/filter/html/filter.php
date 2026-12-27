<?php

require_once __DIR__ . '/../../helper_log.php';

[
    $id_attendance,
    $score,
    $grade_type,
    $updated_at,
    $description,
    $group,
    $student,
    $options
] = filter_data(true);
require_once __DIR__ . '/../../../../src/html/helper_html.php';
?>
<!DOCTYPE html>
<html lang="uk">
    <head>
        <meta charset="UTF-8">
        <title>Оцінки</title>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="stylesheet" href="../css/style.css">
    </head>
    <body>
        <main>
            <a class="close" href="/grades/table/html/grades.php" aria-label="Закрити">×</a>
            <h1>Оцінки · Фільтрація</h1>

            <form method="GET" action="/grades/table/html/grades.php">
                <input type="hidden" name="type" value="filter">

                <label>Група
                    <select name="ID_group">
                        <option value="">Усі</option>
                        <?= render_options($options['ID_group']) ?>
                    </select>
                </label>
                <button type="submit" name="refresh" value="students" formaction="filter.php">Показати студентів</button>

                <label>Студент
                    <select name="ID_student">
                        <option value="">Усі</option>
                        <?= render_options($options['ID_student']) ?>
                    </select>
                </label>
                <button type="submit" name="refresh" value="lessons" formaction="filter.php">Показати заняття</button>

                <label>Заняття
                    <select name="id_attendance">
                        <option value="">Усі</option>
                        <?= render_options($options['ID_attendance']) ?>
                    </select>
                </label>

                <label>Бал
                    <input name="score" type="number" value="<?= h($score) ?>" min="0" max="100" step="0.01">
                </label>

                <label>Тип оцінки
                    <input name="grade_type" type="text" value="<?= h($grade_type) ?>" maxlength="30">
                </label>

                <label>Дата й час оновлення
                    <input
                        name="updated_at"
                        type="datetime-local"
                        value="<?= h(str_replace(' ', 'T', $updated_at)) ?>"
                        step="1">
                </label>

                <label>Опис
                    <input name="description" type="text" value="<?= h($description) ?>">
                </label>
                <button type="submit">Фільтрувати</button>
                <a href="/grades/table/html/grades.php">Скинути фільтри</a>
            </form>
        </main>
    </body>
</html>
