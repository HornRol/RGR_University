<?php

if ($method === 'GET' && $editing) {
    $raw = $_GET['selected_id'] ?? [];
    $ids = is_array($raw) ? selected_ids($raw) : null;

    if ($ids === null || count($ids) !== 1) {
        flash('fail', 'Виберіть один запис для редагування.');
        redirect('/grades/table/html/grades.php');
    }

    $id = $ids[0];

    try {
        $query = db()->prepare(
            'SELECT g.*, st.ID_group, st.ID_student
             FROM GRADES g
             JOIN ATTENDANCE a ON a.ID_attendance = g.ID_attendance
             JOIN STUDENT st ON st.ID_student = a.ID_student
             WHERE g.ID_grade = :id'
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
        redirect('/grades/table/html/grades.php');
        exit;
    }

    return;
}

if ($method === 'POST' && $editing) {
    $raw = $_POST['id_grade'] ?? [];
    $ids = is_array($raw) ? selected_ids($raw) : null;

    if ($ids === null || count($ids) !== 1) {
        flash('fail', 'Виберіть один запис для редагування.');
        redirect('/grades/table/html/grades.php');
    }

    $id = $ids[0];

    if ($refresh) {
        $check = db()->prepare('SELECT 1 FROM GRADES WHERE ID_grade = ?');
        $check->execute([$id]);
        if (!$check->fetchColumn()) {
            http_response_code(404);
            flash('fail', 'Запис уже видалено.');
            $messages = take_flash();
        }
        return;
    }

    $data = valid($record, $id);

    $record['ID_grade'] = $id;

    if ($data === null) {
        $messages = take_flash() ?? [];
        return;
    }

    $data['id'] = $id;

    try {
        $result = edit_grade($data);

        if ($result->rowCount() === 0) {

            $query = db()->prepare(
                'SELECT ID_grade FROM GRADES
                 WHERE ID_grade = :id'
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

        redirect('/grades/table/html/grades.php?type=start');
        exit;

    } catch (PDOException $e) {
        error_log($e->getMessage());
        flash('fail', 'Не вдалося оновити запис.');
    }

    $messages = take_flash();
    return;
}
