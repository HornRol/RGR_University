<?php

require_once __DIR__ . '/../../helper_log.php';

function delete_attendance(array $ids): int {
    require_role(['admin']);
    $pdo = db();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $marks = sql_marks($ids);
    $pdo->beginTransaction();
    try {
        $query = $pdo->prepare("SELECT 1 FROM GRADES WHERE ID_attendance IN ($marks) LIMIT 1 FOR UPDATE");
        $query->execute($ids);
        if ($query->fetchColumn()) {
            throw new DomainException('Є пов’язані оцінки. Спочатку видаліть їх окремо.');
        }

        $query = $pdo->prepare("DELETE FROM `ATTENDANCE` WHERE ID_attendance IN ($marks)");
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

function format_rows(array $arr): array {
    foreach ($arr as $i => $row) {
        $arr[$i]['student_name'] = $row['student_name'] ?? 'Невідомо';
        $arr[$i]['lesson_name'] = $row['lesson_name'] ?? 'Невідомо';
        $arr[$i]['presence_name'] = (string)$row['is_present'] === '1' ? 'Присутній' : 'Відсутній';
    }
    return $arr;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $method === 'POST' ? ($_POST['type'] ?? '') : ($_GET['type'] ?? 'start');

$columns = [
    'student_name' => 'Студент',
    'lesson_name' => 'Заняття',
    'presence_name' => 'Присутність',
    'description' => 'Опис'
];

if (!$isAdmin) {
    unset($columns['description']);
}

$show_delete = false;

if (!$canDelete && in_array($action, ['confirm_delete', 'delete'], true)) {
    forbidden();
}

if ($method === 'GET' && $action === 'confirm_delete') {
    $raw = $_GET['selected_id'] ?? [];
    $ids = is_array($raw) && count($raw) <= 50
        ? selected_ids($raw)
        : null;

    if (!$ids) {
        flash('fail', 'Виберіть від 1 до 50 записів.');
        redirect('/attendance/table/html/attendance.php');
        exit;
    }

    $ids = array_values(array_unique($ids));
    try {
        $marks = sql_marks($ids);
        $query = db()->prepare(
            "SELECT a.*, CONCAT_WS(' · ', CONCAT_WS(' ', st.last_name, st.first_name, st.patronymic), sg.group_name) AS student_name,
                   CONCAT_WS(' · ', sub.name, COALESCE(lg.group_name, 'Без групи'),
                             s.lesson_date, s.lesson_time, s.lesson_type,
                             CONCAT_WS(' ', t.last_name, t.first_name, t.patronymic)) AS lesson_name
            FROM ATTENDANCE a
            LEFT JOIN STUDENT st ON st.ID_student = a.ID_student
            LEFT JOIN SCHEDULE s ON s.ID_schedule = a.ID_schedule
            LEFT JOIN SUBJECT sub ON sub.ID_subject = s.ID_subject
    LEFT JOIN `GROUP` sg ON sg.ID_group = st.ID_group
    LEFT JOIN `GROUP` lg ON lg.ID_group = s.ID_group
            LEFT JOIN TEACHER t ON t.ID_teacher = s.ID_teacher
            WHERE a.ID_attendance IN ($marks) ORDER BY a.ID_attendance"
        );
        $query->execute($ids);
        $selected = $query->fetchAll(PDO::FETCH_ASSOC);
        if (count($selected) !== count($ids)) {
            throw new RuntimeException('Список змінився.');
        }
        $selected = format_rows($selected);
    } catch (Throwable $e) {
        error_log($e->getMessage());
        flash('fail', 'Не вдалося перевірити вибрані записи.');
        redirect('/attendance/table/html/attendance.php');
        exit;
    }

    $confirmation = bin2hex(random_bytes(24));
    $_SESSION['attendance_delete'] = [
        'ids' => $ids,
        'token' => $confirmation,
        'expires' => time() + 600
    ];
    $show_delete = true;
    $messages = take_flash();
    return;
}

if ($method === 'POST' && $action === 'delete') {
    $pending = $_SESSION['attendance_delete'] ?? null;
    $confirmation = $_POST['confirmation'] ?? '';
    if (!is_array($pending) || !is_string($confirmation)
        || !isset($pending['token'], $pending['expires'], $pending['ids'])
        || !hash_equals($pending['token'], $confirmation)
        || $pending['expires'] <= time()) {
        flash('fail', 'Підтвердження застаріло. Виберіть записів повторно.');
        redirect('/attendance/table/html/attendance.php');
        exit;
    }

    unset($_SESSION['attendance_delete']);

    try {
        $deleted = delete_attendance($pending['ids']);
        flash('success', 'Видалено записів: ' . $deleted);
    } catch (DomainException $e) {
        flash('fail', $e->getMessage());
    } catch (Throwable $e) {
        error_log($e->getMessage());
        flash('fail', 'Не вдалося видалити весь список. Перевірте пов’язані записи.');
    }

    redirect('/attendance/table/html/attendance.php');
    exit;
}

$page = max(1, (int)($_GET['page'] ?? 1));
$attendance_list = 10;

$where = '';
$parameters = [];
$conditions = [];

$type = (string)($_GET['type'] ?? 'start');

$messages = take_flash() ?? [];

if ($isTeacher) {
    $conditions[] = 's.ID_teacher = :profile';
    $parameters['profile'] = (int)$user['ID_teacher'];
} elseif ($isStudent) {
    $conditions[] = 'a.ID_student = :profile';
    $parameters['profile'] = (int)$user['ID_student'];
} else {
    [$id_student, $id_schedule, $is_present, $description, $options] = filter_data(false);

    if ($id_student !== '') {
        $conditions[] = 'a.ID_student = :id_student';
        $parameters['id_student'] = $id_student;
    }

    if ($id_schedule !== '') {
        $conditions[] = 'a.ID_schedule = :id_schedule';
        $parameters['id_schedule'] = $id_schedule;
    }

    if ($is_present !== '') {
        $conditions[] = 'a.is_present = :is_present';
        $parameters['is_present'] = $is_present;
    }

    if ($description !== '') {
        $conditions[] = 'a.description LIKE :description';
        $parameters['description'] = "%$description%";
    }
}

if (!empty($conditions)) {
    $where = 'WHERE ' . implode(' AND ', $conditions);
}

if ($isAdmin && $type === 'filter' && empty($where)) {

    flash('fail', "Задайте хоча б один параметр фільтрації.");

    $attendance = [];
    $count = 0;
    $allpages = 1;
    $page = 1;

    $messages = array_merge($messages, take_flash() ?? []);

    return;
}

$query = db()->prepare("SELECT COUNT(*) FROM ATTENDANCE a
    LEFT JOIN SCHEDULE s ON s.ID_schedule = a.ID_schedule $where");

$query->execute($parameters);

$count = (int)$query->fetchColumn();

if ($isAdmin && $type === 'filter' && !empty($where)) {
    if ($count > 0) {
        flash('success', "Знайдено $count записів за заданими параметрами.");
    } else {
        flash('fail', "Записів не знайдено за заданими параметрами.");
    }
    $messages = array_merge($messages, take_flash() ?? []);
}

$allpages = max(1, (int)ceil($count / $attendance_list));
$page = min($page, $allpages);

$query = db()->prepare(
    "SELECT a.*, CONCAT_WS(' · ', CONCAT_WS(' ', st.last_name, st.first_name, st.patronymic), sg.group_name) AS student_name,
           CONCAT_WS(' · ', sub.name, COALESCE(lg.group_name, 'Без групи'),
                     s.lesson_date, s.lesson_time, s.lesson_type,
                     CONCAT_WS(' ', t.last_name, t.first_name, t.patronymic)) AS lesson_name
    FROM ATTENDANCE a
    LEFT JOIN STUDENT st ON st.ID_student = a.ID_student
    LEFT JOIN SCHEDULE s ON s.ID_schedule = a.ID_schedule
    LEFT JOIN SUBJECT sub ON sub.ID_subject = s.ID_subject
    LEFT JOIN `GROUP` sg ON sg.ID_group = st.ID_group
    LEFT JOIN `GROUP` lg ON lg.ID_group = s.ID_group
    LEFT JOIN TEACHER t ON t.ID_teacher = s.ID_teacher
    $where
    ORDER BY a.ID_attendance
    LIMIT :limit OFFSET :offset"
);

foreach ($parameters as $key => $value) {
    $query->bindValue(
        ':' . $key,
        $value,
        is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
    );
}

$query->bindValue(':limit', $attendance_list, PDO::PARAM_INT);

$query->bindValue(':offset', ($page - 1) * $attendance_list, PDO::PARAM_INT);

$query->execute();

$attendance = $query->fetchAll(PDO::FETCH_ASSOC);
$attendance = format_rows($attendance);

[$previousUrl, $nextUrl] = page_urls($page, $allpages, $_GET);
