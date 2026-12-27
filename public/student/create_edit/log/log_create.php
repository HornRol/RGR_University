<?php

if (!empty($creating) && $method === 'POST') {

    $data = valid($record);

    if ($data === null) {
        $messages = take_flash() ?? [];
        return;
    }

    try {
        $sql = 'INSERT INTO STUDENT
            (last_name, first_name, patronymic, birth_date,
             phone, email, status, ID_group, description)
            VALUES
            (:last_name, :first_name, :patronymic, :birth_date,
             :phone, :email, :status, :ID_group, :description)';

        $result = db()->prepare($sql);

        if (!$result->execute($data)) {
            throw new PDOException('Помилка створення запису.');
        }

        flash('success', 'Запис успішно створено.');

        redirect('/student/table/html/student.php?type=start');
        exit;

    } catch (PDOException $e) {
        error_log($e->getMessage());
        flash('fail', 'Не вдалося створити запис.');
    }

    $messages = take_flash();
    return;
}
