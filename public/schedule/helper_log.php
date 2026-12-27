<?php

require_once __DIR__ . '/../../src/helper_log.php';

function option_data(string $variable, string $selected = '', bool $filter = false): array {
    if ($variable === 'ID_group') {
        if ($filter) {
            $q = db()->prepare(
                "SELECT ID_group, group_name FROM `GROUP`
                 WHERE ID_group IN (SELECT DISTINCT ID_group FROM SCHEDULE)
                 ORDER BY group_name"
            );
        } else {
            $q = db()->prepare(
                "SELECT ID_group, group_name FROM `GROUP`
                 ORDER BY group_name"
            );
        }
    } else if ($variable === 'ID_subject') {
        if ($filter) {
            $q = db()->prepare(
                "SELECT ID_subject, name FROM SUBJECT
                 WHERE ID_subject IN (SELECT DISTINCT ID_subject FROM SCHEDULE)
                 ORDER BY name"
            );
        } else {
            $q = db()->prepare(
                "SELECT ID_subject, name FROM SUBJECT
                 ORDER BY name"
            );
        }
    } else if ($variable === 'ID_teacher') {
        if ($filter) {
            $q = db()->prepare(
                "SELECT ID_teacher, CONCAT_WS(' ', last_name, first_name, patronymic)
                 FROM TEACHER
                 WHERE ID_teacher IN (SELECT DISTINCT ID_teacher FROM SCHEDULE)
                 ORDER BY last_name, first_name, patronymic"
            );
        } else {
            $q = db()->prepare(
                "SELECT ID_teacher, CONCAT_WS(' ', last_name, first_name, patronymic)
                 FROM TEACHER
                 ORDER BY last_name, first_name, patronymic"
            );
        }
    } else {
        throw new InvalidArgumentException('Недозволений стовпець');
    }

    $q->execute();
    $arr = $q->fetchAll(PDO::FETCH_KEY_PAIR);

    return ['items' => $arr, 'selected' => $selected];
}

function filter_data(bool $showOptions = false): array {
    $ID_group = trim((string)($_GET['ID_group'] ?? ''));
    $ID_subject = trim((string)($_GET['ID_subject'] ?? ''));
    $id_teacher = trim((string)($_GET['id_teacher'] ?? $_GET['ID_teacher'] ?? ''));
    $lesson_date = trim((string)($_GET['lesson_date'] ?? ''));
    $lesson_time = trim((string)($_GET['lesson_time'] ?? ''));
    $lesson_type = trim((string)($_GET['lesson_type'] ?? ''));
    $classroom = trim((string)($_GET['classroom'] ?? ''));
    $link = trim((string)($_GET['link'] ?? ''));
    $status = trim((string)($_GET['status'] ?? ''));
    $description = trim((string)($_GET['description'] ?? ''));

    $options = [];

    if ($showOptions) {
        $options['ID_group'] = option_data('ID_group', $ID_group, true);
        $options['ID_subject'] = option_data('ID_subject', $ID_subject, true);
        $options['ID_teacher'] = option_data('ID_teacher', $id_teacher, true);
    }

    return [
        $ID_group,
        $ID_subject,
        $id_teacher,
        $lesson_date,
        $lesson_time,
        $lesson_type,
        $classroom,
        $link,
        $status,
        $description,
        $options
    ];
}

function valid(array &$record, ?int $id = null): ?array {
    $hasErrors = false;
    $data = [];
    foreach (['ID_group', 'ID_subject', 'ID_teacher', 'lesson_date', 'lesson_time', 'lesson_type', 'classroom', 'link', 'status', 'description'] as $field) {

        $value = $_POST[$field] ?? '';

        if (!is_string($value) || str_contains($value, chr(0))) {
            $hasErrors = true;
            flash('fail', 'Некоректний формат поля.', $field);
            $data[$field] = '';
            continue;
        }

        $data[$field] = trim($value);
    }

    $record = $data;

    if ($hasErrors) {
        return null;
    }

    if ($data['ID_group'] === '' ||
        filter_var($data['ID_group'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]) === false) {
        flash('fail', 'Перевірте формат поля «Група».', 'ID_group');
        $hasErrors = true;
    } else {
        $query = db()->prepare('SELECT 1 FROM `GROUP` WHERE ID_group = ?');
        $query->execute([$data['ID_group']]);
        if (!$query->fetchColumn()) {
            flash('fail', 'Виберіть наявний запис для поля «Група».', 'ID_group');
            $hasErrors = true;
        }
    }

    if ($data['ID_subject'] === '' ||
        filter_var($data['ID_subject'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]) === false) {
        flash('fail', 'Перевірте формат поля «Предмет».', 'ID_subject');
        $hasErrors = true;
    } else {
        $query = db()->prepare('SELECT 1 FROM `SUBJECT` WHERE ID_subject = ?');
        $query->execute([$data['ID_subject']]);
        if (!$query->fetchColumn()) {
            flash('fail', 'Виберіть наявний запис для поля «Предмет».', 'ID_subject');
            $hasErrors = true;
        }
    }

    if ($data['ID_teacher'] === '' ||
        filter_var($data['ID_teacher'], FILTER_VALIDATE_INT, ['options' => ['min_range' => -2147483648, 'max_range' => 2147483647]]) === false) {
        flash('fail', 'Перевірте формат поля «Викладач».', 'ID_teacher');
        $hasErrors = true;
    } else {
        $query = db()->prepare('SELECT 1 FROM `TEACHER` WHERE ID_teacher = ?');
        $query->execute([$data['ID_teacher']]);
        if (!$query->fetchColumn()) {
            flash('fail', 'Виберіть наявний запис для поля «Викладач».', 'ID_teacher');
            $hasErrors = true;
        }
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $data['lesson_date']);

    if ($data['lesson_date'] === '' ||
        !$date ||
        $date->format('Y-m-d') !== $data['lesson_date'] ||
        (int)$date->format('Y') < 1000) {
        flash('fail', 'Перевірте формат поля «Дата заняття».', 'lesson_date');
        $hasErrors = true;
    }
    if (strlen($data['lesson_time']) === 5) {
        $data['lesson_time'] .= ':00';
    }
    $date = DateTimeImmutable::createFromFormat('!H:i:s', $data['lesson_time']);

    if ($data['lesson_time'] === '' ||
        !$date ||
        $date->format('H:i:s') !== $data['lesson_time']) {
        flash('fail', 'Перевірте формат поля «Час заняття».', 'lesson_time');
        $hasErrors = true;
    }

    if ($data['lesson_type'] === '' ||
        mb_strlen($data['lesson_type'], 'UTF-8') > 30) {
        flash('fail', 'Перевірте формат поля «Тип заняття».', 'lesson_type');
        $hasErrors = true;
    }

    if ($data['classroom'] !== '' && (mb_strlen($data['classroom'], 'UTF-8') > 50)) {
        flash('fail', 'Перевірте формат поля «Аудиторія».', 'classroom');
        $hasErrors = true;
    }
    if ($data['classroom'] === '') {
        $data['classroom'] = null;
    }

    if ($data['link'] !== '' && (mb_strlen($data['link'], 'UTF-8') > 500 ||
        !filter_var($data['link'], FILTER_VALIDATE_URL) ||
        !preg_match('~^https?://~i', $data['link']))) {
        flash('fail', 'Перевірте формат поля «Посилання».', 'link');
        $hasErrors = true;
    }
    if ($data['link'] === '') {
        $data['link'] = null;
    }

    if ($data['status'] === '' ||
        mb_strlen($data['status'], 'UTF-8') > 30) {
        flash('fail', 'Перевірте формат поля «Статус».', 'status');
        $hasErrors = true;
    }

    if ($data['description'] !== '' && (strlen($data['description']) > 65535)) {
        flash('fail', 'Перевірте формат поля «Опис».', 'description');
        $hasErrors = true;
    }
    if ($data['description'] === '') {
        $data['description'] = null;
    }

    if ($hasErrors) {
        return null;
    }

    $sql = 'SELECT 1 FROM `SCHEDULE`
            WHERE ID_group = :ID_group
              AND ID_subject = :ID_subject
              AND ID_teacher = :ID_teacher
              AND lesson_date = :lesson_date
              AND lesson_time = :lesson_time
              AND lesson_type = :lesson_type
              AND status = :status';

    $parameters = [
        'ID_group' => $data['ID_group'],
        'ID_subject' => $data['ID_subject'],
        'ID_teacher' => $data['ID_teacher'],
        'lesson_date' => $data['lesson_date'],
        'lesson_time' => $data['lesson_time'],
        'lesson_type' => $data['lesson_type'],
        'status' => $data['status']
    ];

    if ($id !== null) {
        $sql .= ' AND ID_schedule <> :id';
        $parameters['id'] = $id;
    }

    $query = db()->prepare($sql . ' LIMIT 1');
    $query->execute($parameters);

    if ($query->fetchColumn()) {
        flash('fail', 'Таке заняття вже є в розкладі.');
        return null;
    }

    return $data;
}

function form_options(array|false $record): array {
    $options = [];

    $notFound = http_response_code() === 404;
    if (!$notFound) {
        $options['ID_group'] = option_data('ID_group', $record['ID_group'] ?? '');
        $options['ID_subject'] = option_data('ID_subject', $record['ID_subject'] ?? '');
        $options['ID_teacher'] = option_data('ID_teacher', $record['ID_teacher'] ?? '');
    }

    return [$notFound, $options];
}
