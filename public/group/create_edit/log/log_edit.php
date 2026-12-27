<?php

if ($method === 'GET' && $editing) {
    $raw = $_GET['selected_id'] ?? [];
    $ids = is_array($raw) ? selected_ids($raw) : null;

    if ($ids === null || count($ids) !== 1) {
        flash('fail', 'Виберіть один запис для редагування.');
        redirect('/group/table/html/group.php');
    }

    $id = $ids[0];

    try {
        $query = db()->prepare(
            'SELECT * FROM `GROUP` WHERE ID_group = :id'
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
        redirect('/group/table/html/group.php');
        exit;
    }

    return;
}

if ($method === 'POST' && $editing) {
    $raw = $_POST['id_group'] ?? [];
    $ids = is_array($raw) ? selected_ids($raw) : null;

    if ($ids === null || count($ids) !== 1) {
        flash('fail', 'Виберіть один запис для редагування.');
        redirect('/group/table/html/group.php');
    }

    $id = $ids[0];

    $data = valid($record, $id);

    if ($data === null) {
        $messages = take_flash() ?? [];
        return;
    }

    $data['id'] = $id;

    try {
        $sql = 'UPDATE `GROUP` SET
            group_name = :group_name,
            ID_specialty = :ID_specialty,
            enrollment_year = :enrollment_year,
            comment = :comment
            WHERE ID_group = :id';

        $result = db()->prepare($sql);

        if (!$result->execute($data)) {
            throw new PDOException('Помилка редагування запису.');
        }

        if ($result->rowCount() === 0) {

            $query = db()->prepare(
                'SELECT ID_group FROM `GROUP`
                 WHERE ID_group = :id'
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

        redirect('/group/table/html/group.php?type=start');
        exit;

    } catch (PDOException $e) {
        error_log($e->getMessage());
        if ((int)($e->errorInfo[1] ?? 0) === 1062) {
            flash('fail', 'Група з такою назвою вже існує.', 'group_name');
        } else {
            flash('fail', 'Не вдалося оновити запис.');
        }
    }

    $messages = take_flash();
    return;
}
