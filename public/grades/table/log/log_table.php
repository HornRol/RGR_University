<?php

require_once __DIR__ . '/../../helper_log.php';

function format_rows(array $arr): array {
    foreach ($arr as $i => $row) {
        $arr[$i]['presence_name'] = (string)$row['is_present'] === '1' ? 'Присутній' : 'Відсутній';
        $arr[$i]['attendance_name'] = implode(' · ', [
            $row['student_name'], $row['group_name'], $row['subject_name'],
            $row['lesson_type'], $row['teacher_name'], $row['lesson_date'], $row['lesson_time'], $arr[$i]['presence_name']
        ]);
    }
    return $arr;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $method === 'POST' ? ($_POST['type'] ?? '') : ($_GET['type'] ?? 'start');

$columns = [
    'student_name' => 'Студент',
    'group_name' => 'Група',
    'subject_name' => 'Предмет',
    'lesson_type' => 'Тип заняття',
    'teacher_name' => 'Викладач',
    'lesson_date' => 'Дата заняття',
    'lesson_time' => 'Час заняття',
    'presence_name' => 'Присутність',
    'score' => 'Бал',
    'grade_type' => 'Тип оцінки',
    'updated_at' => 'Дата й час оновлення',
    'description' => 'Опис'
];

if (!$isAdmin) {
    unset($columns['description'], $columns['updated_at']);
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
        redirect('/grades/table/html/grades.php');
        exit;
    }

    $ids = array_values(array_unique($ids));
    try {
        $marks = sql_marks($ids);
        $owner = $isTeacher ? ' AND s.ID_teacher = ?' : '';
        $params = $isTeacher ? [...$ids, $user['ID_teacher']] : $ids;
        $query = db()->prepare(
            "SELECT g.*, CONCAT_WS(' ', st.last_name, st.first_name, st.patronymic) AS student_name,
                   gr.group_name, a.is_present, sub.name AS subject_name, s.lesson_type,
                   CONCAT_WS(' ', t.last_name, t.first_name, t.patronymic) AS teacher_name,
                   s.lesson_date, s.lesson_time
            FROM GRADES g
            LEFT JOIN ATTENDANCE a ON a.ID_attendance = g.ID_attendance
            LEFT JOIN STUDENT st ON st.ID_student = a.ID_student
            LEFT JOIN SCHEDULE s ON s.ID_schedule = a.ID_schedule
            LEFT JOIN SUBJECT sub ON sub.ID_subject = s.ID_subject
    LEFT JOIN `GROUP` gr ON gr.ID_group = st.ID_group
            LEFT JOIN TEACHER t ON t.ID_teacher = s.ID_teacher
            WHERE g.ID_grade IN ($marks)$owner ORDER BY g.ID_grade"
        );
        $query->execute($params);
        $selected = $query->fetchAll(PDO::FETCH_ASSOC);
        if (count($selected) !== count($ids)) {
            throw new RuntimeException('Список змінився.');
        }
        $selected = format_rows($selected);
    } catch (Throwable $e) {
        error_log($e->getMessage());
        flash('fail', 'Не вдалося перевірити вибрані записи.');
        redirect('/grades/table/html/grades.php');
        exit;
    }

    $confirmation = bin2hex(random_bytes(24));
    $_SESSION['grades_delete'] = [
        'ids' => $ids,
        'token' => $confirmation,
        'expires' => time() + 600
    ];
    $show_delete = true;
    $messages = take_flash();
    return;
}

if ($method === 'POST' && $action === 'delete') {
    $pending = $_SESSION['grades_delete'] ?? null;
    $confirmation = $_POST['confirmation'] ?? '';
    if (!is_array($pending) || !is_string($confirmation)
        || !isset($pending['token'], $pending['expires'], $pending['ids'])
        || !hash_equals($pending['token'], $confirmation)
        || $pending['expires'] <= time()) {
        flash('fail', 'Підтвердження застаріло. Виберіть записів повторно.');
        redirect('/grades/table/html/grades.php');
        exit;
    }

    unset($_SESSION['grades_delete']);

    try {
        $deleted = delete_grades($pending['ids']);
        flash('success', 'Видалено записів: ' . $deleted);
    } catch (Throwable $e) {
        error_log($e->getMessage());
        flash('fail', 'Не вдалося видалити весь список. Перевірте пов’язані записи.');
    }

    redirect('/grades/table/html/grades.php');
    exit;
}

$page = max(1, (int)($_GET['page'] ?? 1));
$grades_list = 10;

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
    [
        $id_attendance,
        $score,
        $grade_type,
        $updated_at,
        $description,
        $group,
        $student,
        $options
    ] = filter_data(false);

    if ($group !== '') {
        $conditions[] = 'st.ID_group = :ID_group';
        $parameters['ID_group'] = $group;
    }

    if ($student !== '') {
        $conditions[] = 'st.ID_student = :student';
        $parameters['student'] = $student;
    }

    if ($id_attendance !== '') {
        $conditions[] = 'g.ID_attendance = :id_attendance';
        $parameters['id_attendance'] = $id_attendance;
    }

    if ($score !== '') {
        $conditions[] = 'g.score = :score';
        $parameters['score'] = $score;
    }

    if ($grade_type !== '') {
        $conditions[] = 'g.grade_type LIKE :grade_type';
        $parameters['grade_type'] = "%$grade_type%";
    }

    if ($updated_at !== '') {
        $conditions[] = 'g.updated_at = :updated_at';
        $parameters['updated_at'] = str_replace('T', ' ', $updated_at);
    }

    if ($description !== '') {
        $conditions[] = 'g.description LIKE :description';
        $parameters['description'] = "%$description%";
    }
}

if (!empty($conditions)) {
    $where = 'WHERE ' . implode(' AND ', $conditions);
}

if ($isAdmin && $type === 'filter' && empty($where)) {

    flash('fail', "Задайте хоча б один параметр фільтрації.");

    $grades = [];
    $count = 0;
    $allpages = 1;
    $page = 1;

    $messages = array_merge($messages, take_flash() ?? []);

    return;
}

$query = db()->prepare("SELECT COUNT(*) FROM GRADES g
    LEFT JOIN ATTENDANCE a ON a.ID_attendance = g.ID_attendance
    LEFT JOIN STUDENT st ON st.ID_student = a.ID_student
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

$allpages = max(1, (int)ceil($count / $grades_list));
$page = min($page, $allpages);

$query = db()->prepare(
    "SELECT g.*, CONCAT_WS(' ', st.last_name, st.first_name, st.patronymic) AS student_name,
           gr.group_name, a.is_present, sub.name AS subject_name, s.lesson_type,
           CONCAT_WS(' ', t.last_name, t.first_name, t.patronymic) AS teacher_name,
           s.lesson_date, s.lesson_time
    FROM GRADES g
    LEFT JOIN ATTENDANCE a ON a.ID_attendance = g.ID_attendance
    LEFT JOIN STUDENT st ON st.ID_student = a.ID_student
    LEFT JOIN SCHEDULE s ON s.ID_schedule = a.ID_schedule
    LEFT JOIN SUBJECT sub ON sub.ID_subject = s.ID_subject
    LEFT JOIN `GROUP` gr ON gr.ID_group = st.ID_group
    LEFT JOIN TEACHER t ON t.ID_teacher = s.ID_teacher
    $where
    ORDER BY g.ID_grade
    LIMIT :limit OFFSET :offset"
);

foreach ($parameters as $key => $value) {
    $query->bindValue(
        ':' . $key,
        $value,
        is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
    );
}

$query->bindValue(':limit', $grades_list, PDO::PARAM_INT);

$query->bindValue(':offset', ($page - 1) * $grades_list, PDO::PARAM_INT);

$query->execute();

$grades = $query->fetchAll(PDO::FETCH_ASSOC);
$grades = format_rows($grades);

[$previousUrl, $nextUrl] = page_urls($page, $allpages, $_GET);
