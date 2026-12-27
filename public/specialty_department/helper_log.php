<?php

require_once __DIR__ . '/../../src/helper_log.php';

function option_data(string $variable, string $selected = '', bool $filter = false): array {
    if ($variable === 'ID_specialty') {
        if ($filter) {
            $q = db()->prepare(
                "SELECT ID_specialty, name FROM SPECIALTY
                 WHERE ID_specialty IN (SELECT DISTINCT ID_specialty FROM SPECIALTY_DEPARTMENT)
                 ORDER BY name"
            );
        } else {
            $q = db()->prepare(
                "SELECT ID_specialty, name FROM SPECIALTY
                 ORDER BY name"
            );
        }
    } else if ($variable === 'ID_department') {
        if ($filter) {
            $q = db()->prepare(
                "SELECT ID_department, name FROM DEPARTMENT
                 WHERE ID_department IN (SELECT DISTINCT ID_department FROM SPECIALTY_DEPARTMENT)
                 ORDER BY name"
            );
        } else {
            $q = db()->prepare(
                "SELECT ID_department, name FROM DEPARTMENT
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
    $id_specialty = trim((string)($_GET['id_specialty'] ?? $_GET['ID_specialty'] ?? ''));
    $id_department = trim((string)($_GET['id_department'] ?? $_GET['ID_department'] ?? ''));
    $description = trim((string)($_GET['description'] ?? ''));

    $options = [];

    if ($showOptions) {
        $options['ID_specialty'] = option_data('ID_specialty', $id_specialty, true);
        $options['ID_department'] = option_data('ID_department', $id_department, true);
    }

    return [$id_specialty, $id_department, $description, $options];
}

function valid(array &$record, ?int $id = null): ?array {
    $hasErrors = false;
    $data = [];
    foreach (['ID_specialty', 'ID_department', 'description'] as $field) {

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

    if ($data['ID_department'] === '' ||
        filter_var($data['ID_department'], FILTER_VALIDATE_INT, ['options' => ['min_range' => -2147483648, 'max_range' => 2147483647]]) === false) {
        flash('fail', 'Перевірте формат поля «Департамент».', 'ID_department');
        $hasErrors = true;
    } else {
        $query = db()->prepare('SELECT 1 FROM `DEPARTMENT` WHERE ID_department = ?');
        $query->execute([$data['ID_department']]);
        if (!$query->fetchColumn()) {
            flash('fail', 'Виберіть наявний запис для поля «Департамент».', 'ID_department');
            $hasErrors = true;
        }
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

    $sql = 'SELECT 1 FROM `SPECIALTY_DEPARTMENT`
            WHERE ID_specialty = :ID_specialty
              AND ID_department = :ID_department';

    $parameters = [
        'ID_specialty' => $data['ID_specialty'],
        'ID_department' => $data['ID_department']
    ];

    if ($id !== null) {
        $sql .= ' AND ID_specialty_department <> :id';
        $parameters['id'] = $id;
    }

    $query = db()->prepare($sql . ' LIMIT 1');
    $query->execute($parameters);

    if ($query->fetchColumn()) {
        flash('fail', 'Ця спеціальність уже пов’язана з вибраним департаментом.', 'ID_department');
        return null;
    }

    return $data;
}

function form_options(array|false $record): array {
    $options = [];

    $notFound = http_response_code() === 404;
    if (!$notFound) {
        $options['ID_specialty'] = option_data('ID_specialty', $record['ID_specialty'] ?? '');
        $options['ID_department'] = option_data('ID_department', $record['ID_department'] ?? '');
    }

    return [$notFound, $options];
}
