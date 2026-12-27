<?php

require_once __DIR__ . '/../../helper_log.php';

function delete_schedules(array $ids): int {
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
                WHERE ID_schedule IN ($marks)
            )
        ");
        $query->execute($ids);

        $query = $pdo->prepare("DELETE FROM `ATTENDANCE` WHERE ID_schedule IN ($marks)");
        $query->execute($ids);

        $query = $pdo->prepare("DELETE FROM `SCHEDULE` WHERE ID_schedule IN ($marks)");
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
        $arr[$i]['subject_name'] = $row['subject_name'] ?? 'Невідомо';
        $arr[$i]['teacher_name'] = $row['teacher_name'] ?? 'Невідомо';
        $arr[$i]['group_label'] = $row['group_label'] ?? 'Без групи';
    }
    return $arr;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $method === 'POST' ? ($_POST['type'] ?? '') : ($_GET['type'] ?? 'start');

$columns = [
    'group_label' => 'Група',
    'subject_name' => 'Предмет',
    'teacher_name' => 'Викладач',
    'lesson_date' => 'Дата заняття',
    'lesson_time' => 'Час заняття',
    'lesson_type' => 'Тип заняття',
    'classroom' => 'Аудиторія',
    'link' => 'Посилання',
    'status' => 'Статус',
    'description' => 'Опис'
];

if (!$isAdmin) {
    unset($columns['description'], $columns['link']);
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
        redirect('/schedule/table/html/schedule.php');
        exit;
    }

    $ids = array_values(array_unique($ids));
    try {
        $marks = sql_marks($ids);
        $query = db()->prepare(
            "SELECT s.*, sub.name AS subject_name,
                   CONCAT_WS(' ', t.last_name, t.first_name, t.patronymic) AS teacher_name,
                   gr.group_name AS group_label
            FROM SCHEDULE s
            LEFT JOIN SUBJECT sub ON sub.ID_subject = s.ID_subject
            LEFT JOIN TEACHER t ON t.ID_teacher = s.ID_teacher
            LEFT JOIN `GROUP` gr ON gr.ID_group = s.ID_group
            WHERE s.ID_schedule IN ($marks) ORDER BY s.ID_schedule"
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
        redirect('/schedule/table/html/schedule.php');
        exit;
    }

    $confirmation = bin2hex(random_bytes(24));
    $_SESSION['schedule_delete'] = [
        'ids' => $ids,
        'token' => $confirmation,
        'expires' => time() + 600
    ];
    $show_delete = true;
    $messages = take_flash();
    return;
}

if ($method === 'POST' && $action === 'delete') {
    $pending = $_SESSION['schedule_delete'] ?? null;
    $confirmation = $_POST['confirmation'] ?? '';
    if (!is_array($pending) || !is_string($confirmation)
        || !isset($pending['token'], $pending['expires'], $pending['ids'])
        || !hash_equals($pending['token'], $confirmation)
        || $pending['expires'] <= time()) {
        flash('fail', 'Підтвердження застаріло. Виберіть записів повторно.');
        redirect('/schedule/table/html/schedule.php');
        exit;
    }

    unset($_SESSION['schedule_delete']);

    try {
        $deleted = delete_schedules($pending['ids']);
        flash('success', 'Видалено записів: ' . $deleted);
    } catch (Throwable $e) {
        error_log($e->getMessage());
        flash('fail', 'Не вдалося видалити весь список. Перевірте пов’язані записи.');
    }

    redirect('/schedule/table/html/schedule.php');
    exit;
}

$page = max(1, (int)($_GET['page'] ?? 1));
$schedule_list = 10;

$where = '';
$parameters = [];
$conditions = [];

$type = (string)($_GET['type'] ?? 'start');

$messages = take_flash() ?? [];

if ($isTeacher) {
    $conditions[] = 's.ID_teacher = :profile';
    $parameters['profile'] = (int)$user['ID_teacher'];
} elseif ($isStudent) {
    $conditions[] = 's.ID_group = (SELECT ID_group FROM STUDENT WHERE ID_student = :profile)';
    $parameters['profile'] = (int)$user['ID_student'];
} else {
    [
        $ID_group,
        $ID_subject,
        $id_teacher,
        $lesson_date,
        $lesson_time,
        $lesson_type,
        $classroom,
        $link,
        $status,
        $description,
        $options
    ] = filter_data(false);

    if ($ID_group !== '') {
        $conditions[] = 's.ID_group = :ID_group';
        $parameters['ID_group'] = $ID_group;
    }

    if ($ID_subject !== '') {
        $conditions[] = 's.ID_subject = :ID_subject';
        $parameters['ID_subject'] = $ID_subject;
    }

    if ($id_teacher !== '') {
        $conditions[] = 's.ID_teacher = :id_teacher';
        $parameters['id_teacher'] = $id_teacher;
    }

    if ($lesson_date !== '') {
        $conditions[] = 's.lesson_date = :lesson_date';
        $parameters['lesson_date'] = $lesson_date;
    }

    if ($lesson_time !== '') {
        $conditions[] = 's.lesson_time = :lesson_time';
        $parameters['lesson_time'] = $lesson_time;
    }

    if ($lesson_type !== '') {
        $conditions[] = 's.lesson_type LIKE :lesson_type';
        $parameters['lesson_type'] = "%$lesson_type%";
    }

    if ($classroom !== '') {
        $conditions[] = 's.classroom LIKE :classroom';
        $parameters['classroom'] = "%$classroom%";
    }

    if ($link !== '') {
        $conditions[] = 's.link LIKE :link';
        $parameters['link'] = "%$link%";
    }

    if ($status !== '') {
        $conditions[] = 's.status LIKE :status';
        $parameters['status'] = "%$status%";
    }

    if ($description !== '') {
        $conditions[] = 's.description LIKE :description';
        $parameters['description'] = "%$description%";
    }
}

if (!empty($conditions)) {
    $where = 'WHERE ' . implode(' AND ', $conditions);
}

if ($isAdmin && $type === 'filter' && empty($where)) {

    flash('fail', "Задайте хоча б один параметр фільтрації.");

    $schedules = [];
    $count = 0;
    $allpages = 1;
    $page = 1;

    $messages = array_merge($messages, take_flash() ?? []);

    return;
}

$query = db()->prepare("SELECT COUNT(*) FROM SCHEDULE s $where");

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

$allpages = max(1, (int)ceil($count / $schedule_list));
$page = min($page, $allpages);

$query = db()->prepare(
    "SELECT s.*, sub.name AS subject_name,
           CONCAT_WS(' ', t.last_name, t.first_name, t.patronymic) AS teacher_name,
           gr.group_name AS group_label
    FROM SCHEDULE s
    LEFT JOIN SUBJECT sub ON sub.ID_subject = s.ID_subject
    LEFT JOIN TEACHER t ON t.ID_teacher = s.ID_teacher
    LEFT JOIN `GROUP` gr ON gr.ID_group = s.ID_group
    $where
    ORDER BY s.lesson_date, s.lesson_time, s.ID_schedule
    LIMIT :limit OFFSET :offset"
);

foreach ($parameters as $key => $value) {
    $query->bindValue(
        ':' . $key,
        $value,
        is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
    );
}

$query->bindValue(':limit', $schedule_list, PDO::PARAM_INT);

$query->bindValue(':offset', ($page - 1) * $schedule_list, PDO::PARAM_INT);

$query->execute();

$schedules = $query->fetchAll(PDO::FETCH_ASSOC);
$schedules = format_rows($schedules);

[$previousUrl, $nextUrl] = page_urls($page, $allpages, $_GET);
