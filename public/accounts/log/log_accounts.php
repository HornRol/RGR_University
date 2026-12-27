<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../src/helper_log.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $role = $_POST['role'] ?? null;
    $person = filter_var($_POST['person'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if (!$id || !in_array($role, ['pending', 'teacher', 'student'], true) || ($role !== 'pending' && !$person)) {
        flash('fail', 'Виберіть коректну роль та навчальний профіль.');
        redirect('/accounts/html/accounts.php');
    }

    try {
        $pdo = db();
        $pdo->beginTransaction();
        $q = $pdo->prepare("UPDATE APP_USERS SET role=?, ID_teacher=?, ID_student=? WHERE ID_user=? AND role<>'admin'");
        $q->execute([$role, $role === 'teacher' ? $person : null, $role === 'student' ? $person : null, $id]);

        $pdo->commit();
        flash('success', 'Призначення збережено.');
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('fail', 'Не вдалося зберегти. Профіль відсутній або вже прив’язаний до облікового запису.');
    }

    redirect('/accounts/html/accounts.php');
}

$accounts = db_select("SELECT ID_user,login,role,ID_teacher,ID_student FROM APP_USERS ORDER BY ID_user")->fetchAll();

$teachers = db_select("SELECT ID_teacher id, CONCAT_WS(' ',last_name,first_name,patronymic) name FROM TEACHER ORDER BY last_name,first_name")->fetchAll();

$students = db_select("SELECT s.ID_student id, CONCAT_WS(' ',s.last_name,s.first_name,s.patronymic,g.group_name) name FROM STUDENT s JOIN `GROUP` g ON g.ID_group=s.ID_group ORDER BY s.last_name,s.first_name")->fetchAll();

$title = 'Облікові записи';

$notices = take_flash();
