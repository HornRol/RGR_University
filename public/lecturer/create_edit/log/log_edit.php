<?php

if ($method === 'GET' && $editing) {
    $raw = $_GET['selected_id'] ?? [];
    $ids = is_array($raw) ? selected_ids($raw) : null;

    if ($ids === null || count($ids) !== 1) {
        flash('fail', 'Виберіть один запис для редагування.');
        redirect('/lecturer/table/html/lecturer.php');
    }

    $id = $ids[0];

    try {
        $query = db()->prepare(
            'SELECT * FROM TEACHER WHERE ID_teacher = :id'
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
        redirect('/lecturer/table/html/lecturer.php');
        exit;
    }

    return;
}

if ($method === 'POST' && $editing) {
    $raw = $_POST['id_teacher'] ?? [];
    $ids = is_array($raw) ? selected_ids($raw) : null;

    if ($ids === null || count($ids) !== 1) {
        flash('fail', 'Виберіть один запис для редагування.');
        redirect('/lecturer/table/html/lecturer.php');
    }

    $id = $ids[0];

    $data = valid($record, $id);

    $record['ID_teacher'] = $id;

    if ($data === null) {
        $messages = take_flash() ?? [];
        return;
    }

    $data['id'] = $id;

    try {
        $sql = 'UPDATE TEACHER SET
            last_name = :last_name,
            first_name = :first_name,
            patronymic = :patronymic,
            birth_date = :birth_date,
            phone = :phone,
            email = :email,
            position = :position,
            ID_department = :ID_department,
            status = :status,
            description = :description
            WHERE ID_teacher = :id';

        $result = db()->prepare($sql);

        if (!$result->execute($data)) {
            throw new PDOException('Помилка редагування запису.');
        }

        if ($result->rowCount() === 0) {

            $query = db()->prepare(
                'SELECT ID_teacher FROM TEACHER
                 WHERE ID_teacher = :id'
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

        redirect('/lecturer/table/html/lecturer.php?type=start');
        exit;

    } catch (PDOException $e) {
        error_log($e->getMessage());
        flash('fail', 'Не вдалося оновити запис.');
    }

    $messages = take_flash();
    return;
}
