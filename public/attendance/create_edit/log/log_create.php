<?php

if (!empty($creating) && $method === 'POST') {

    $data = valid($record);

    if ($data === null) {
        $messages = take_flash() ?? [];
        return;
    }

    try {
        $result = create_attendance($data);

        flash('success', 'Запис додано.');

        redirect('/attendance/table/html/attendance.php?type=start');
        exit;

    } catch (PDOException $e) {
        error_log($e->getMessage());
        if ((int)($e->errorInfo[1] ?? 0) === 1062) {
            flash('fail', 'Відвідування цього заняття для студента вже записано.', 'ID_schedule');
        } else {
            flash('fail', 'Не вдалося створити запис.');
        }
    }

    $messages = take_flash();
    return;
}
