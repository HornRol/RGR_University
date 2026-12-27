<?php

require_once __DIR__ . '/../../helper_log.php';

[$record, $messages, $method, $editing, $creating] = form_state('/grades/table/html/grades.php');

if ($isTeacher) {
    [$id, $record, $messages, $lessons, $choice] = teacher_form('grades', $editing, $method);
    $notFound = false;
} else {
    $refresh = refresh_grade_form($record, $method);

    require __DIR__ . '/../log/log_edit.php';
    require __DIR__ . '/../log/log_create.php';

    [$notFound, $options] = form_options($record);
}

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
            <h1>Оцінки · <?= $editing ? 'Редагування' : 'Створення' ?></h1>
            <?php message_out($messages); ?>
            <?php if ($notFound): ?>
                <a href="/grades/table/html/grades.php">Повернутися до таблиці</a>
            <?php elseif ($isTeacher && !$lessons): ?>
                <p>Спочатку внесіть відвідуваність на своєму занятті.</p>
            <?php else: ?>
                <form method="post" action="create_edit.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="type" value="<?= $editing ? 'edit' : 'create' ?>">
                    <?php if ($isTeacher): ?>
                        <?php if ($editing): ?>
                            <input type="hidden" name="selected_id[]" value="<?= (int)$id ?>">
                            <p><?= h($lessons[$choice]['label']) ?></p>
                        <?php else: ?>
                            <label>Заняття та студент
                                <select name="lesson" required>
                                    <option value="">Оберіть заняття та студента</option>
                                    <?php foreach ($lessons as $key => $lesson): ?>
                                        <option value="<?= h((string)$key) ?>" <?= (string)$key === $choice ? 'selected' : '' ?>>
                                            <?= h($lesson['label']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php if ($editing): ?>
                            <input type="hidden" name="id_grade[]" value="<?= h((string)$id) ?>">
                        <?php endif; ?>

                        <label>Група
                            <select name="ID_group" required>
                                <option value="">Оберіть значення</option>
                                <?= render_options($options['ID_group']) ?>
                            </select>
                            <?php message_out($messages, 'ID_group'); ?>
                        </label>
                        <button type="submit" name="refresh" value="students" formnovalidate>Показати студентів</button>

                        <label>Студент
                            <select name="ID_student" required>
                                <option value="">Оберіть значення</option>
                                <?= render_options($options['ID_student']) ?>
                            </select>
                            <?php message_out($messages, 'ID_student'); ?>
                        </label>
                        <button type="submit" name="refresh" value="lessons" formnovalidate>Показати заняття</button>

                        <label>Заняття
                            <select name="ID_attendance" required>
                                <option value="">Оберіть значення</option>
                                <?= render_options($options['ID_attendance']) ?>
                            </select>
                            <?php message_out($messages, 'ID_attendance'); ?>
                        </label>
                    <?php endif; ?>

                    <label>Бал
                        <input
                            name="score"
                            type="number"
                            value="<?= h($record['score'] ?? '') ?>"
                            required
                            min="0"
                            max="100"
                            step="0.01">
                        <?php message_out($messages, 'score'); ?>
                    </label>

                    <label>Тип оцінки
                        <input
                            name="grade_type"
                            type="text"
                            value="<?= h($record['grade_type'] ?? '') ?>"
                            required
                            maxlength="30">
                        <?php message_out($messages, 'grade_type'); ?>
                    </label>

                    <?php if ($isAdmin): ?>
                        <label>Дата й час оновлення
                            <input
                                name="updated_at"
                                type="datetime-local"
                                value="<?= h(str_replace(' ', 'T', $record['updated_at'] ?? '')) ?>"
                                step="1">
                            <?php message_out($messages, 'updated_at'); ?>
                        </label>

                        <label>Опис
                            <textarea name="description" rows="3"><?= h($record['description'] ?? '') ?></textarea>
                            <?php message_out($messages, 'description'); ?>
                        </label>
                    <?php endif; ?>
                    <button type="submit"><?= $editing ? 'Зберегти зміни' : 'Створити' ?></button>
                    <a href="/grades/table/html/grades.php">Скасувати</a>
                </form>
            <?php endif; ?>
        </main>
    </body>
</html>
