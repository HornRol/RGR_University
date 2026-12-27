<?php

require_once __DIR__ . '/../../helper_log.php';

function delete_students(array $ids): int {
    require_role(['admin']);
    $pdo = db();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $marks = sql_marks($ids);
    $pdo->beginTransaction();
    try {
        $query = $pdo->prepare("
            DELETE FROM `GRADES`
            WHERE ID_attendance IN (
                SELECT ID_attendance FROM ATTENDANCE
                WHERE ID_student IN ($marks)
            )
        ");
        $query->execute($ids);

        $query = $pdo->prepare("DELETE FROM `ATTENDANCE` WHERE ID_student IN ($marks)");
        $query->execute($ids);

        $query = $pdo->prepare("DELETE FROM `STUDENT` WHERE ID_student IN ($marks)");
        $query->execute($ids);
        $deleted = $query->rowCount();
        if ($deleted !== count($ids)) {
            throw new RuntimeException('Список записів змінився.');
        }
        $pdo->commit();
        return $deleted;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $method === 'POST' ? ($_POST['type'] ?? '') : ($_GET['type'] ?? 'start');

$show_delete = false;

if ($method === 'GET' && $action === 'confirm_delete') {
    $raw = $_GET['selected_id'] ?? [];
    $ids = is_array($raw) && count($raw) <= 50
        ? selected_ids($raw)
        : null;

    if (!$ids) {
        flash('fail', 'Виберіть від 1 до 50 записів.');
        redirect('/student/table/html/student.php');
        exit;
    }

    $ids = array_values(array_unique($ids));
    try {
        $marks = sql_marks($ids);
        $query = db()->prepare("SELECT st.*, gr.group_name FROM STUDENT st JOIN `GROUP` gr ON gr.ID_group = st.ID_group WHERE st.ID_student IN ($marks) ORDER BY st.ID_student");
        $query->execute($ids);
        $selected = $query->fetchAll(PDO::FETCH_ASSOC);
        if (count($selected) !== count($ids)) {
            throw new RuntimeException('Список змінився.');
        }
    } catch (Throwable $e) {
        error_log($e->getMessage());
        flash('fail', 'Не вдалося перевірити вибрані записи.');
        redirect('/student/table/html/student.php');
        exit;
    }

    $confirmation = bin2hex(random_bytes(24));
    $_SESSION['student_delete'] = [
        'ids' => $ids,
        'token' => $confirmation,
        'expires' => time() + 600
    ];
    $show_delete = true;
    $messages = take_flash();
    return;
}

if ($method === 'POST' && $action === 'delete') {
    $pending = $_SESSION['student_delete'] ?? null;
    $confirmation = $_POST['confirmation'] ?? '';
    if (!is_array($pending) || !is_string($confirmation)
        || !isset($pending['token'], $pending['expires'], $pending['ids'])
        || !hash_equals($pending['token'], $confirmation)
        || $pending['expires'] <= time()) {
        flash('fail', 'Підтвердження застаріло. Виберіть записів повторно.');
        redirect('/student/table/html/student.php');
        exit;
    }

    unset($_SESSION['student_delete']);

    try {
        $deleted = delete_students($pending['ids']);
        flash('success', 'Видалено записів: ' . $deleted);
    } catch (Throwable $e) {
        error_log($e->getMessage());
        flash('fail', 'Не вдалося видалити весь список. Перевірте пов’язані записи.');
    }

    redirect('/student/table/html/student.php');
    exit;
}

$page = max(1, (int)($_GET['page'] ?? 1));
$student_list = 10;

$where = '';
$parameters = [];
$conditions = [];

$type = (string)($_GET['type'] ?? 'start');

$messages = take_flash() ?? [];

[
    $first_name,
    $last_name,
    $patronymic,
    $birth_date,
    $phone,
    $email,
    $status,
    $ID_group,
    $description,
    $options
] = filter_data(false);

if ($first_name !== '') {
    $conditions[] = 'first_name LIKE :first_name';
    $parameters['first_name'] = "%$first_name%";
}

if ($last_name !== '') {
    $conditions[] = 'last_name LIKE :last_name';
    $parameters['last_name'] = "%$last_name%";
}

if ($patronymic !== '') {
    $conditions[] = 'patronymic LIKE :patronymic';
    $parameters['patronymic'] = "%$patronymic%";
}

if ($birth_date !== '') {
    $conditions[] = 'birth_date = :birth_date';
    $parameters['birth_date'] = $birth_date;
}

if ($phone !== '') {
    $conditions[] = 'phone LIKE :phone';
    $parameters['phone'] = "%$phone%";
}

if ($email !== '') {
    $conditions[] = 'email LIKE :email';
    $parameters['email'] = "%$email%";
}

if ($status !== '') {
    $conditions[] = 'status = :status';
    $parameters['status'] = $status;
}

if ($ID_group !== '') {
    $conditions[] = 'st.ID_group = :ID_group';
    $parameters['ID_group'] = $ID_group;
}

if ($description !== '') {
    $conditions[] = 'description LIKE :description';
    $parameters['description'] = "%$description%";
}

if (!empty($conditions)) {
    $where = 'WHERE ' . implode(' AND ', $conditions);
}

if ($type === 'filter' && empty($where)) {

    flash('fail', "Задайте хоча б один параметр фільтрації.");

    $students = [];
    $count = 0;
    $allpages = 1;
    $page = 1;

    $messages = array_merge($messages, take_flash() ?? []);

    return;
}

$query = db()->prepare("SELECT COUNT(*) FROM STUDENT st $where");

$query->execute($parameters);

$count = (int)$query->fetchColumn();

if ($type === 'filter' && !empty($where)) {
    if ($count > 0) {
        flash('success', "Знайдено $count записів за заданими параметрами.");
    } else {
        flash('fail', "Записів не знайдено за заданими параметрами.");
    }
    $messages = array_merge($messages, take_flash() ?? []);
}

$allpages = max(1, (int)ceil($count / $student_list));
$page = min($page, $allpages);

$query = db()->prepare(
    "SELECT st.*, gr.group_name
    FROM STUDENT st
    JOIN `GROUP` gr ON gr.ID_group = st.ID_group
    $where
    ORDER BY st.ID_student
    LIMIT :limit OFFSET :offset"
);

foreach ($parameters as $key => $value) {
    $query->bindValue(
        ':' . $key,
        $value,
        is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
    );
}

$query->bindValue(':limit', $student_list, PDO::PARAM_INT);

$query->bindValue(':offset', ($page - 1) * $student_list, PDO::PARAM_INT);

$query->execute();

$students = $query->fetchAll(PDO::FETCH_ASSOC);

[$previousUrl, $nextUrl] = page_urls($page, $allpages, $_GET);
