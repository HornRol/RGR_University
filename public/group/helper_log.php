<?php

require_once __DIR__ . '/../../src/helper_log.php';

function option_data(string $variable, string $selected = '', bool $filter = false): array {
    if ($variable === 'ID_specialty') {
        if ($filter) {
            $q = db()->prepare(
                "SELECT ID_specialty, name FROM SPECIALTY
                 WHERE ID_specialty IN (SELECT DISTINCT ID_specialty FROM `GROUP`)
                 ORDER BY name"
            );
        } else {
            $q = db()->prepare(
                "SELECT ID_specialty, name FROM SPECIALTY
                 ORDER BY name"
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
    $group_name = trim((string)($_GET['group_name'] ?? ''));
    $id_specialty = trim((string)($_GET['id_specialty'] ?? $_GET['ID_specialty'] ?? ''));
    $enrollment_year = trim((string)($_GET['enrollment_year'] ?? ''));
    $comment = trim((string)($_GET['comment'] ?? ''));

    $options = [];

    if ($showOptions) {
        $options['ID_specialty'] = option_data('ID_specialty', $id_specialty, true);
    }

    return [$group_name, $id_specialty, $enrollment_year, $comment, $options];
}

function valid(array &$record, ?int $id = null): ?array {
    $hasErrors = false;
    $data = [];
    foreach (['group_name', 'ID_specialty', 'enrollment_year', 'comment'] as $field) {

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

    if (($data['group_name'] === '' ||
        mb_strlen($data['group_name'], 'UTF-8') > 10)) {
        flash('fail', 'Перевірте формат поля «Назва групи».', 'group_name');
        $hasErrors = true;
    }

    if ($data['ID_specialty'] === '' ||
        filter_var($data['ID_specialty'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]) === false) {
        flash('fail', 'Перевірте формат поля «Спеціальність».', 'ID_specialty');
        $hasErrors = true;
    } else {
        $query = db()->prepare('SELECT 1 FROM `SPECIALTY` WHERE ID_specialty = ?');
        $query->execute([$data['ID_specialty']]);
        if (!$query->fetchColumn()) {
            flash('fail', 'Виберіть наявний запис для поля «Спеціальність».', 'ID_specialty');
            $hasErrors = true;
        }
    }

    if ($data['enrollment_year'] === '' ||
        filter_var($data['enrollment_year'], FILTER_VALIDATE_INT, ['options' => ['min_range' => -2147483648, 'max_range' => 2147483647]]) === false) {
        flash('fail', 'Перевірте формат поля «Рік вступу».', 'enrollment_year');
        $hasErrors = true;
    }

    if ($data['comment'] !== '' && (strlen($data['comment']) > 65535)) {
        flash('fail', 'Перевірте формат поля «Коментар».', 'comment');
        $hasErrors = true;
    }
    if ($data['comment'] === '') {
        $data['comment'] = null;
    }

    if ($hasErrors) {
        return null;
    }

    $sql = 'SELECT 1 FROM `GROUP`
            WHERE group_name = :group_name
              AND ID_specialty = :ID_specialty
              AND enrollment_year = :enrollment_year';

    $parameters = [
        'group_name' => $data['group_name'],
        'ID_specialty' => $data['ID_specialty'],
        'enrollment_year' => $data['enrollment_year']
    ];

    if ($id !== null) {
        $sql .= ' AND ID_group <> :id';
        $parameters['id'] = $id;
    }

    $query = db()->prepare($sql . ' LIMIT 1');
    $query->execute($parameters);

    if ($query->fetchColumn()) {
        flash('fail', 'Група з такими даними вже існує.', 'group_name');
        return null;
    }

    return $data;
}

function form_options(array|false $record): array {
    $options = [];

    $notFound = http_response_code() === 404;
    if (!$notFound) {
        $options['ID_specialty'] = option_data('ID_specialty', $record['ID_specialty'] ?? '');
    }

    return [$notFound, $options];
}
