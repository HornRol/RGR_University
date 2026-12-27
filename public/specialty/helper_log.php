<?php

require_once __DIR__ . '/../../src/helper_log.php';

function option_data(string $variable, string $selected = ''): array {
    if ($variable === 'ID_specialty') {
        $q = db()->prepare('SELECT ID_specialty, name FROM SPECIALTY ORDER BY name');
    } else {
        throw new InvalidArgumentException('Недозволений стовпець');
    }

    $q->execute();
    $arr = $q->fetchAll(PDO::FETCH_KEY_PAIR);

    return ['items' => $arr, 'selected' => $selected];
}

function filter_data(bool $showOptions = false): array {
    $id_specialty = trim((string)($_GET['id_specialty'] ?? $_GET['ID_specialty'] ?? ''));
    $specialty_code = trim((string)($_GET['specialty_code'] ?? ''));
    $name = trim((string)($_GET['name'] ?? ''));
    $description = trim((string)($_GET['description'] ?? ''));

    $options = [];

    if ($showOptions) {
        $options['ID_specialty'] = option_data('ID_specialty', $id_specialty);
    }

    return [$id_specialty, $specialty_code, $name, $description, $options];
}

function valid(array &$record, ?int $id = null): ?array {
    $hasErrors = false;
    $data = [];
    foreach (['specialty_code', 'name', 'description'] as $field) {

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

    if (($data['specialty_code'] === '' ||
        mb_strlen($data['specialty_code'], 'UTF-8') > 3)) {
        flash('fail', 'Перевірте формат поля «Код спеціальності».', 'specialty_code');
        $hasErrors = true;
    }

    if ($data['name'] === '' ||
        mb_strlen($data['name'], 'UTF-8') > 200) {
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

    $sql = 'SELECT 1 FROM `SPECIALTY`
            WHERE specialty_code = :specialty_code
              AND name = :name';

    $parameters = [
        'specialty_code' => $data['specialty_code'],
        'name' => $data['name']
    ];

    if ($id !== null) {
        $sql .= ' AND ID_specialty <> :id';
        $parameters['id'] = $id;
    }

    $query = db()->prepare($sql . ' LIMIT 1');
    $query->execute($parameters);

    if ($query->fetchColumn()) {
        flash('fail', 'Спеціальність із таким кодом і назвою вже існує.', 'specialty_code');
        return null;
    }

    return $data;
}

function form_options(array|false $record): array {
    $options = [];

    $notFound = http_response_code() === 404;

    return [$notFound, $options];
}
