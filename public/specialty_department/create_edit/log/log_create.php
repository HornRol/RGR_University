<?php

if (!empty($creating) && $method === 'POST') {

    $data = valid($record);

    if ($data === null) {
        $messages = take_flash() ?? [];
        return;
    }

    try {
        $sql = 'INSERT INTO SPECIALTY_DEPARTMENT
            (ID_specialty, ID_department, description)
            VALUES
            (:ID_specialty, :ID_department, :description)';

        $result = db()->prepare($sql);

        if (!$result->execute($data)) {
            throw new PDOException('Помилка створення запису.');
        }

        flash('success', 'Запис додано.');

        redirect('/specialty_department/table/html/specialty_department.php?type=start');
        exit;

    } catch (PDOException $e) {
        error_log($e->getMessage());
        if ((int)($e->errorInfo[1] ?? 0) === 1062) {
            flash('fail', 'Ця спеціальність уже пов’язана з вибраним департаментом.', 'ID_department');
        } else {
            flash('fail', 'Не вдалося створити запис.');
        }
    }

    $messages = take_flash();
    return;
}
