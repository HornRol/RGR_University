<?php

if (!empty($creating) && $method === 'POST') {

    $data = valid($record);

    if ($data === null) {
        $messages = take_flash() ?? [];
        return;
    }

    try {
        $sql = 'INSERT INTO SCHEDULE
            (ID_group, ID_subject, ID_teacher, lesson_date, lesson_time, lesson_type, classroom, link, status, description)
            VALUES
            (:ID_group, :ID_subject, :ID_teacher, :lesson_date, :lesson_time, :lesson_type, :classroom, :link, :status, :description)';

        $result = db()->prepare($sql);

        if (!$result->execute($data)) {
            throw new PDOException('Помилка створення запису.');
        }

        flash('success', 'Запис додано.');

        redirect('/schedule/table/html/schedule.php?type=start');
        exit;

    } catch (PDOException $e) {
        error_log($e->getMessage());
        flash('fail', 'Не вдалося створити запис.');
    }

    $messages = take_flash();
    return;
}
