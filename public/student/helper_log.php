<?php

require_once __DIR__ . '/../../src/helper_log.php';

function option_data(string $variable, string $selected = '', bool $filter = false): array {
    if ($variable === 'ID_group') {
        if ($filter) {
            $q = db()->prepare(
                "SELECT ID_group, group_name FROM `GROUP`
                 WHERE ID_group IN (SELECT DISTINCT ID_group FROM STUDENT)
                 ORDER BY group_name"
            );
        } else {
            $q = db()->prepare(
                "SELECT ID_group, group_name FROM `GROUP`
                 ORDER BY group_name"
            );
        }
    } else if ($variable === 'status') {
        $q = db()->prepare('SELECT DISTINCT status, status FROM STUDENT ORDER BY status');
    } else {
        throw new InvalidArgumentException('Недозволений стовпець');
    }

    $q->execute();
    $arr = $q->fetchAll(PDO::FETCH_KEY_PAIR);
    if ($variable === 'status' && !$filter && !$arr) {
        $arr = [
            'Навчається' => 'Навчається',
            'Відрахований' => 'Відрахований',
            'Академвідпустка' => 'Академвідпустка',
            'Завершив навчання' => 'Завершив навчання'
        ];
    }

    return ['items' => $arr, 'selected' => $selected];
}

function filter_data(bool $showOptions = false): array {
    $first_name = trim((string)($_GET['first_name'] ?? ''));
    $last_name = trim((string)($_GET['last_name'] ?? ''));
    $patronymic = trim((string)($_GET['patronymic'] ?? ''));
    $birth_date = trim((string)($_GET['birth_date'] ?? ''));
    $phone = trim((string)($_GET['phone'] ?? ''));
    $email = trim((string)($_GET['email'] ?? ''));
    $status = trim((string)($_GET['status'] ?? ''));
    $ID_group = trim((string)($_GET['ID_group'] ?? ''));
    $description = trim((string)($_GET['description'] ?? ''));

    $options = [];

    if ($showOptions) {
        $options['status'] = option_data('status', $status, true);
        $options['ID_group'] = option_data('ID_group', $ID_group, true);
    }

    return [
        $first_name,
        $last_name,
        $patronymic,
        $birth_date,
        $phone,
        $email,
        $status,
        $ID_group,
        $description,
        $options
    ];
}

function valid(array &$record, ?int $id = null): ?array {
    $hasErrors = false;
    $data = [];

    foreach (['first_name', 'last_name', 'patronymic',
              'birth_date', 'phone', 'email', 'status',
              'ID_group', 'description'] as $field) {

        $value = $_POST[$field] ?? '';

        if (!is_string($value)) {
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

    if (empty($data['first_name']) ||
        mb_strlen($data['first_name'], 'UTF-8') > 20) {

        $hasErrors = true;
        flash('fail', "Вкажіть ім'я (до 20 символів).", 'first_name');
    }

    if (empty($data['last_name']) ||
        mb_strlen($data['last_name'], 'UTF-8') > 30) {

        $hasErrors = true;
        flash('fail', 'Вкажіть прізвище (до 30 символів).', 'last_name');
    }

    if ($data['patronymic'] !== '' &&
        mb_strlen($data['patronymic'], 'UTF-8') > 30) {

        $hasErrors = true;
        flash('fail', 'Вкажіть по батькові (до 30 символів).', 'patronymic');
    }

    if (empty($data['status']) ||
        mb_strlen($data['status'], 'UTF-8') > 20) {

        $hasErrors = true;
        flash('fail', 'Вкажіть коректний статус студента.', 'status');
    }

    if (empty($data['ID_group']) ||
        filter_var($data['ID_group'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]) === false) {

        $hasErrors = true;
        flash('fail', 'Вкажіть коректну групу студента.', 'ID_group');
    } else {
        $query = db()->prepare('SELECT 1 FROM `GROUP` WHERE ID_group = ?');
        $query->execute([$data['ID_group']]);
        if (!$query->fetchColumn()) {
            flash('fail', 'Виберіть наявну групу.', 'ID_group');
            $hasErrors = true;
        }
    }

    if ($data['phone'] === '' ||
        !preg_match('/^(?:\+[1-9][0-9]{6,14}|0[0-9]{9})$/D',
                    $data['phone'])) {

        $hasErrors = true;
        flash('fail', 'Вкажіть коректний номер студента.', 'phone');
    }

    if ($data['email'] !== '' &&
        (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) ||
         mb_strlen($data['email'], 'UTF-8') > 50)) {

        $hasErrors = true;
        flash('fail', 'Некоректна електронна адреса.', 'email');
    }

    if ($data['birth_date'] !== '') {

        if (!preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D',
                        $data['birth_date'])) {

            $hasErrors = true;
            flash('fail', 'Некоректний формат дати народження.', 'birth_date');

        } else {

            $date = DateTimeImmutable::createFromFormat(
                '!Y-m-d', $data['birth_date']
            );

            if (!$date ||
                $date->format('Y-m-d') !== $data['birth_date'] ||
                $date > new DateTimeImmutable('today')) {

                $hasErrors = true;
                flash('fail', 'Некоректно вказана дата народження.', 'birth_date');
            }
        }
    }

    if (!$hasErrors) {

        $data['patronymic'] = $data['patronymic'] !== ''
            ? $data['patronymic'] : null;

        $data['birth_date'] = $data['birth_date'] !== ''
            ? $data['birth_date'] : null;

        $data['email'] = $data['email'] !== ''
            ? $data['email'] : null;

        $sql = 'SELECT 1 FROM STUDENT
                WHERE last_name = :last_name
                  AND first_name = :first_name
                  AND status = :status
                  AND ID_group = :ID_group';

        $parameters = [
            'last_name' => $data['last_name'],
            'first_name' => $data['first_name'],
            'status' => $data['status'],
            'ID_group' => $data['ID_group']
        ];

        if ($id !== null) {
            $sql .= ' AND ID_student <> :id';
            $parameters['id'] = $id;
        }

        $query = db()->prepare($sql . ' LIMIT 1');
        $query->execute($parameters);

        if ($query->fetchColumn()) {
            flash('fail', 'Студент із такими даними вже існує.');
            return null;
        }

        return $data;
    }

    return null;
}

function form_options(array|false $record): array {
    $options = [];

    $notFound = http_response_code() === 404;
    if (!$notFound) {
        $options['status'] = option_data('status', $record['status'] ?? '');
        $options['ID_group'] = option_data('ID_group', $record['ID_group'] ?? '');
    }

    return [$notFound, $options];
}
