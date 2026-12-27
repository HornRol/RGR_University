<?php

require_once __DIR__ . '/../../src/helper_log.php';

function filter_data(): array {
    require_role(['admin']);

    $id_department = trim((string)($_GET['id_department'] ?? $_GET['ID_department'] ?? ''));
    $name = trim((string)($_GET['name'] ?? ''));
    $description = trim((string)($_GET['description'] ?? ''));

    return [$id_department, $name, $description];
}

function valid(array &$record, ?int $id = null): ?array {
    $hasErrors = false;
    $data = [];
    foreach (['name', 'description'] as $field) {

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

    $sql = 'SELECT 1 FROM `DEPARTMENT`
            WHERE name = :name';

    $parameters = [
        'name' => $data['name']
    ];

    if ($id !== null) {
        $sql .= ' AND ID_department <> :id';
        $parameters['id'] = $id;
    }

    $query = db()->prepare($sql . ' LIMIT 1');
    $query->execute($parameters);

    if ($query->fetchColumn()) {
        flash('fail', 'Департамент із такою назвою вже існує.', 'name');
        return null;
    }

    return $data;
}

function form_options(array|false $record): array {
    $options = [];

    $notFound = http_response_code() === 404;

    return [$notFound, $options];
}
