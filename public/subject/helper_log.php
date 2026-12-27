<?php

require_once __DIR__ . '/../../src/helper_log.php';

function option_data(string $variable, string $selected = ''): array {
    if ($variable === 'ID_subject') {
        $q = db()->prepare('SELECT ID_subject, name FROM SUBJECT ORDER BY name');
    } else {
        throw new InvalidArgumentException('Недозволений стовпець');
    }

    $q->execute();
    $arr = $q->fetchAll(PDO::FETCH_KEY_PAIR);

    return ['items' => $arr, 'selected' => $selected];
}

function filter_data(bool $showOptions = false): array {
    $id_subject = trim((string)($_GET['id_subject'] ?? $_GET['ID_subject'] ?? ''));
    $name = trim((string)($_GET['name'] ?? ''));
    $total_hours = trim((string)($_GET['total_hours'] ?? ''));
    $assessment_type = trim((string)($_GET['assessment_type'] ?? ''));
    $course_year = trim((string)($_GET['course_year'] ?? ''));
    $semester = trim((string)($_GET['semester'] ?? ''));
    $description = trim((string)($_GET['description'] ?? ''));

    $options = [];

    if ($showOptions) {
        $options['ID_subject'] = option_data('ID_subject', $id_subject);
    }

    return [
        $id_subject,
        $name,
        $total_hours,
        $assessment_type,
        $course_year,
        $semester,
        $description,
        $options
    ];
}

function valid(array &$record, ?int $id = null): ?array {
    $hasErrors = false;
    $data = [];
    foreach (['name', 'total_hours', 'assessment_type', 'course_year', 'semester', 'description'] as $field) {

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

    if ($data['name'] === '' ||
        mb_strlen($data['name'], 'UTF-8') > 150) {
        flash('fail', 'Перевірте формат поля «Назва».', 'name');
        $hasErrors = true;
    }

    if ($data['total_hours'] !== '' && (filter_var($data['total_hours'], FILTER_VALIDATE_INT, ['options' => ['min_range' => -2147483648, 'max_range' => 2147483647]]) === false)) {
        flash('fail', 'Перевірте формат поля «Загальна кількість годин».', 'total_hours');
        $hasErrors = true;
    }
    if ($data['total_hours'] === '') {
        $data['total_hours'] = null;
    }

    if ($data['assessment_type'] !== '' && (mb_strlen($data['assessment_type'], 'UTF-8') > 50)) {
        flash('fail', 'Перевірте формат поля «Форма контролю».', 'assessment_type');
        $hasErrors = true;
    }
    if ($data['assessment_type'] === '') {
        $data['assessment_type'] = null;
    }

    if ($data['course_year'] !== '' && (filter_var($data['course_year'], FILTER_VALIDATE_INT, ['options' => ['min_range' => -2147483648, 'max_range' => 2147483647]]) === false)) {
        flash('fail', 'Перевірте формат поля «Курс».', 'course_year');
        $hasErrors = true;
    }
    if ($data['course_year'] === '') {
        $data['course_year'] = null;
    }

    if ($data['semester'] !== '' && (filter_var($data['semester'], FILTER_VALIDATE_INT, ['options' => ['min_range' => -2147483648, 'max_range' => 2147483647]]) === false)) {
        flash('fail', 'Перевірте формат поля «Семестр».', 'semester');
        $hasErrors = true;
    }
    if ($data['semester'] === '') {
        $data['semester'] = null;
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

    $sql = 'SELECT 1 FROM `SUBJECT`
            WHERE name = :name';

    $parameters = [
        'name' => $data['name']
    ];

    if ($id !== null) {
        $sql .= ' AND ID_subject <> :id';
        $parameters['id'] = $id;
    }

    $query = db()->prepare($sql . ' LIMIT 1');
    $query->execute($parameters);

    if ($query->fetchColumn()) {
        flash('fail', 'Предмет із такою назвою вже існує.', 'name');
        return null;
    }

    return $data;
}

function form_options(array|false $record): array {
    $options = [];

    $notFound = http_response_code() === 404;

    return [$notFound, $options];
}
