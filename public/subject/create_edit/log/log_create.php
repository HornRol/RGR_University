<?php

if (!empty($creating) && $method === 'POST') {

    $data = valid($record);

    if ($data === null) {
        $messages = take_flash() ?? [];
        return;
    }

    try {
        $sql = 'INSERT INTO SUBJECT
            (name, total_hours, assessment_type, course_year, semester, description)
            VALUES
            (:name, :total_hours, :assessment_type, :course_year, :semester, :description)';

        $result = db()->prepare($sql);

        if (!$result->execute($data)) {
            throw new PDOException('Помилка створення запису.');
        }

        flash('success', 'Запис додано.');

        redirect('/subject/table/html/subject.php?type=start');
        exit;

    } catch (PDOException $e) {
        error_log($e->getMessage());
        if ((int)($e->errorInfo[1] ?? 0) === 1062) {
            flash('fail', 'Предмет із такою назвою вже існує.', 'name');
        } else {
            flash('fail', 'Не вдалося створити запис.');
        }
    }

    $messages = take_flash();
    return;
}
