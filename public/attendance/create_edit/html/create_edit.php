<?php

require_once __DIR__ . '/../../helper_log.php';

[$record, $messages, $method, $editing, $creating] = form_state('/attendance/table/html/attendance.php');

if ($isTeacher) {
    [$id, $record, $messages, $lessons, $choice] = teacher_form('attendance', $editing, $method);
    $notFound = false;
} else {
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
        <title>Відвідуваність</title>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="stylesheet" href="../css/style.css">
    </head>
    <body>
        <main>
            <a class="close" href="/attendance/table/html/attendance.php" aria-label="Закрити">×</a>
            <h1>Відвідуваність · <?= $editing ? 'Редагування' : 'Створення' ?></h1>
            <?php message_out($messages); ?>
            <?php if ($notFound): ?>
                <a href="/attendance/table/html/attendance.php">Повернутися до таблиці</a>
            <?php elseif ($isTeacher && !$lessons): ?>
                <p>Немає занять зі студентами без відмітки.</p>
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
                            <input type="hidden" name="id_attendance[]" value="<?= h((string)$id) ?>">
                        <?php endif; ?>

                        <label>Студент
                            <select name="ID_student" required>
                                <option value="">Оберіть значення</option>
                                <?= render_options($options['ID_student']) ?>
                            </select>
                            <?php message_out($messages, 'ID_student'); ?>
                        </label>

                        <label>Заняття
                            <select name="ID_schedule" required>
                                <option value="">Оберіть значення</option>
                                <?= render_options($options['ID_schedule']) ?>
                            </select>
                            <?php message_out($messages, 'ID_schedule'); ?>
                        </label>
                    <?php endif; ?>

                    <label>Присутність
                        <select name="is_present" required>
                            <option value="">Оберіть значення</option>
                            <option value="1" <?= (string)($record['is_present'] ?? '') === '1' ? 'selected' : '' ?>>Присутній</option>
                            <option value="0" <?= (string)($record['is_present'] ?? '') === '0' ? 'selected' : '' ?>>Відсутній</option>
                        </select>
                        <?php message_out($messages, 'is_present'); ?>
                    </label>

                    <?php if ($isAdmin): ?>
                        <label>Опис
                            <textarea name="description" rows="3"><?= h($record['description'] ?? '') ?></textarea>
                            <?php message_out($messages, 'description'); ?>
                        </label>
                    <?php endif; ?>
                    <button type="submit"><?= $editing ? 'Зберегти зміни' : 'Створити' ?></button>
                    <a href="/attendance/table/html/attendance.php">Скасувати</a>
                </form>
            <?php endif; ?>
        </main>
    </body>
</html>
