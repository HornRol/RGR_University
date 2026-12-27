<?php

if ($method === 'GET' && $editing) {
    $raw = $_GET['selected_id'] ?? [];
    $ids = is_array($raw) ? selected_ids($raw) : null;

    if ($ids === null || count($ids) !== 1) {
        flash('fail', 'Виберіть один запис для редагування.');
        redirect('/specialty_department/table/html/specialty_department.php');
    }

    $id = $ids[0];

    try {
        $query = db()->prepare(
            'SELECT * FROM SPECIALTY_DEPARTMENT WHERE ID_specialty_department = :id'
        );

        $query->execute(['id' => $id]);

        $record = $query->fetch(PDO::FETCH_ASSOC);

        if (!$record) {
            http_response_code(404);
            flash('fail', 'Запис не знайдено.');
            $messages = take_flash();
            return;
        }

    } catch (PDOException $e) {
        error_log($e->getMessage());
        flash('fail', 'Не вдалося отримати дані запису.');
        redirect('/specialty_department/table/html/specialty_department.php');
        exit;
    }

    return;
}

if ($method === 'POST' && $editing) {
    $raw = $_POST['id_specialty_department'] ?? [];
    $ids = is_array($raw) ? selected_ids($raw) : null;

    if ($ids === null || count($ids) !== 1) {
        flash('fail', 'Виберіть один запис для редагування.');
        redirect('/specialty_department/table/html/specialty_department.php');
    }

    $id = $ids[0];

    $data = valid($record, $id);

    if ($data === null) {
        $messages = take_flash() ?? [];
        return;
    }

    $data['id'] = $id;

    try {
        $sql = 'UPDATE SPECIALTY_DEPARTMENT SET
            ID_specialty = :ID_specialty,
            ID_department = :ID_department,
            description = :description
            WHERE ID_specialty_department = :id';

        $result = db()->prepare($sql);

        if (!$result->execute($data)) {
            throw new PDOException('Помилка редагування запису.');
        }

        if ($result->rowCount() === 0) {

            $query = db()->prepare(
                'SELECT ID_specialty_department FROM SPECIALTY_DEPARTMENT
                 WHERE ID_specialty_department = :id'
            );

            $query->execute(['id' => $id]);

            if (!$query->fetch(PDO::FETCH_ASSOC)) {
                http_response_code(404);
                flash('fail', 'Запис уже видалено.');
                $messages = take_flash();
                return;
            }

            flash('success', 'Дані залишилися без змін.');

        } else {
            flash('success', 'Зміни збережено.');
        }

        redirect('/specialty_department/table/html/specialty_department.php?type=start');
        exit;

    } catch (PDOException $e) {
        error_log($e->getMessage());
        if ((int)($e->errorInfo[1] ?? 0) === 1062) {
            flash('fail', 'Ця спеціальність уже пов’язана з вибраним департаментом.', 'ID_department');
        } else {
            flash('fail', 'Не вдалося оновити запис.');
        }
    }

    $messages = take_flash();
    return;
}
