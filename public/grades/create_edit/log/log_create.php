<?php

if (!empty($creating) && $method === 'POST' && empty($refresh)) {

    $data = valid($record);

    if ($data === null) {
        $messages = take_flash() ?? [];
        return;
    }

    try {
        $result = create_grade($data);

        flash('success', 'Запис додано.');

        redirect('/grades/table/html/grades.php?type=start');
        exit;

    } catch (PDOException $e) {
        error_log($e->getMessage());
        flash('fail', 'Не вдалося створити запис.');
    }

    $messages = take_flash();
    return;
}
