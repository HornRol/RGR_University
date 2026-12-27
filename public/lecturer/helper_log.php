<?php

require_once __DIR__ . '/../../src/helper_log.php';

function option_data(string $variable, string $selected = '', bool $filter = false): array {
    if ($variable === 'ID_department') {
        if ($filter) {
            $q = db()->prepare(
                "SELECT ID_department, name FROM DEPARTMENT
                 WHERE ID_department IN (SELECT DISTINCT ID_department FROM TEACHER)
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
    $id_teacher = trim((string)($_GET['id_teacher'] ?? $_GET['ID_teacher'] ?? ''));
    $last_name = trim((string)($_GET['last_name'] ?? ''));
    $first_name = trim((string)($_GET['first_name'] ?? ''));
    $patronymic = trim((string)($_GET['patronymic'] ?? ''));
    $birth_date = trim((string)($_GET['birth_date'] ?? ''));
    $phone = trim((string)($_GET['phone'] ?? ''));
    $email = trim((string)($_GET['email'] ?? ''));
    $position = trim((string)($_GET['position'] ?? ''));
    $id_department = trim((string)($_GET['id_department'] ?? $_GET['ID_department'] ?? ''));
    $status = trim((string)($_GET['status'] ?? ''));
    $description = trim((string)($_GET['description'] ?? ''));

    $options = [];

    if ($showOptions) {
        $options['ID_department'] = option_data('ID_department', $id_department, true);
    }

    return [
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
    ];
}

function valid(array &$record, ?int $id = null): ?array {
    $hasErrors = false;
    $data = [];
    foreach (['last_name', 'first_name', 'patronymic', 'birth_date', 'phone', 'email', 'position', 'ID_department', 'status', 'description'] as $field) {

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

    if ($data['last_name'] === '' ||
        mb_strlen($data['last_name'], 'UTF-8') > 100) {
        flash('fail', 'Перевірте формат поля «Прізвище».', 'last_name');
        $hasErrors = true;
    }

    if ($data['first_name'] === '' ||
        mb_strlen($data['first_name'], 'UTF-8') > 100) {
        flash('fail', 'Перевірте формат поля «Ім’я».', 'first_name');
        $hasErrors = true;
    }

    if ($data['patronymic'] !== '' && (mb_strlen($data['patronymic'], 'UTF-8') > 100)) {
        flash('fail', 'Перевірте формат поля «По батькові».', 'patronymic');
        $hasErrors = true;
    }
    if ($data['patronymic'] === '') {
        $data['patronymic'] = null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $data['birth_date']);

    if ($data['birth_date'] !== '' && (!$date ||
        $date->format('Y-m-d') !== $data['birth_date'] ||
        (int)$date->format('Y') < 1000 ||
        $date > new DateTimeImmutable('today'))) {
        flash('fail', 'Перевірте формат поля «Дата народження».', 'birth_date');
        $hasErrors = true;
    }
    if ($data['birth_date'] === '') {
        $data['birth_date'] = null;
    }

    if ($data['phone'] === '' ||
        !preg_match('/^(?:[+][1-9][0-9]{6,14}|0[0-9]{9})$/D', $data['phone'])) {

        flash('fail', 'Вкажіть коректний номер викладача.', 'phone');
        $hasErrors = true;
    }

    if ($data['email'] !== '' && (mb_strlen($data['email'], 'UTF-8') > 150 ||
        !filter_var($data['email'], FILTER_VALIDATE_EMAIL))) {
        flash('fail', 'Перевірте формат поля «Електронна пошта».', 'email');
        $hasErrors = true;
    }
    if ($data['email'] === '') {
        $data['email'] = null;
    }

    if ($data['position'] !== '' && (mb_strlen($data['position'], 'UTF-8') > 100)) {
        flash('fail', 'Перевірте формат поля «Посада».', 'position');
        $hasErrors = true;
    }
    if ($data['position'] === '') {
        $data['position'] = null;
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

    if ($data['status'] !== '' && (mb_strlen($data['status'], 'UTF-8') > 30)) {
        flash('fail', 'Перевірте формат поля «Статус».', 'status');
        $hasErrors = true;
    }
    if ($data['status'] === '') {
        $data['status'] = null;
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

    $sql = 'SELECT 1 FROM `TEACHER`
            WHERE last_name = :last_name
              AND first_name = :first_name
              AND ID_department = :ID_department';

    $parameters = [
        'last_name' => $data['last_name'],
        'first_name' => $data['first_name'],
        'ID_department' => $data['ID_department']
    ];

    if ($id !== null) {
        $sql .= ' AND ID_teacher <> :id';
        $parameters['id'] = $id;
    }

    $query = db()->prepare($sql . ' LIMIT 1');
    $query->execute($parameters);

    if ($query->fetchColumn()) {
        flash('fail', 'Викладач із таким прізвищем та іменем уже є в цьому департаменті.');
        return null;
    }

    return $data;
}

function form_options(array|false $record): array {
    $options = [];

    $notFound = http_response_code() === 404;
    if (!$notFound) {
        $options['ID_department'] = option_data('ID_department', $record['ID_department'] ?? '');
    }

    return [$notFound, $options];
}
