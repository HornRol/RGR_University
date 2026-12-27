<?php

require_once __DIR__ . '/../../helper_log.php';

function delete_subjects(array $ids): int {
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
                WHERE ID_schedule IN (
                    SELECT ID_schedule FROM SCHEDULE
                    WHERE ID_subject IN ($marks)
                )
            )
        ");
        $query->execute($ids);

        $query = $pdo->prepare("
            DELETE FROM `ATTENDANCE`
            WHERE ID_schedule IN (
                SELECT ID_schedule FROM SCHEDULE
                WHERE ID_subject IN ($marks)
            )
        ");
        $query->execute($ids);

        $query = $pdo->prepare("DELETE FROM `SCHEDULE` WHERE ID_subject IN ($marks)");
        $query->execute($ids);

        $query = $pdo->prepare("DELETE FROM `SUBJECT` WHERE ID_subject IN ($marks)");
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
        flash('fail', 'Виберіть хоча б один предмет.');
        redirect('/subject/table/html/subject.php');
        exit;
    }

    $ids = array_values(array_unique($ids));
    try {
        $marks = sql_marks($ids);
        $query = db()->prepare("SELECT * FROM SUBJECT WHERE ID_subject IN ($marks) ORDER BY ID_subject");
        $query->execute($ids);
        $selected = $query->fetchAll(PDO::FETCH_ASSOC);
        if (count($selected) !== count($ids)) {
            throw new RuntimeException('Список змінився.');
        }
    } catch (Throwable $e) {
        error_log($e->getMessage());
        flash('fail', 'Не вдалося перевірити вибрані записи.');
        redirect('/subject/table/html/subject.php');
        exit;
    }

    $confirmation = bin2hex(random_bytes(24));
    $_SESSION['subject_delete'] = [
        'ids' => $ids,
        'token' => $confirmation,
        'expires' => time() + 600
    ];
    $show_delete = true;
    $messages = take_flash();
    return;
}

if ($method === 'POST' && $action === 'delete') {
    $pending = $_SESSION['subject_delete'] ?? null;
    $confirmation = $_POST['confirmation'] ?? '';
    if (!is_array($pending) || !is_string($confirmation)
        || !isset($pending['token'], $pending['expires'], $pending['ids'])
        || !hash_equals($pending['token'], $confirmation)
        || $pending['expires'] <= time()) {
        flash('fail', 'Підтвердження застаріло. Виберіть записів повторно.');
        redirect('/subject/table/html/subject.php');
        exit;
    }

    unset($_SESSION['subject_delete']);

    try {
        $deleted = delete_subjects($pending['ids']);
        flash('success', 'Видалено записів: ' . $deleted);
    } catch (Throwable $e) {
        error_log($e->getMessage());
        flash('fail', 'Не вдалося видалити весь список. Перевірте пов’язані записи.');
    }

    redirect('/subject/table/html/subject.php');
    exit;
}

$page = max(1, (int)($_GET['page'] ?? 1));
$subject_list = 10;

$where = '';
$parameters = [];
$conditions = [];

$type = (string)($_GET['type'] ?? 'start');

$messages = take_flash() ?? [];

[
    $id_subject,
    $name,
    $total_hours,
    $assessment_type,
    $course_year,
    $semester,
    $description,
    $options
] = filter_data(false);

if ($id_subject !== '') {
    $conditions[] = 'ID_subject = :id_subject';
    $parameters['id_subject'] = $id_subject;
}

if ($name !== '') {
    $conditions[] = 'name LIKE :name';
    $parameters['name'] = "%$name%";
}

if ($total_hours !== '') {
    $conditions[] = 'total_hours = :total_hours';
    $parameters['total_hours'] = $total_hours;
}

if ($assessment_type !== '') {
    $conditions[] = 'assessment_type LIKE :assessment_type';
    $parameters['assessment_type'] = "%$assessment_type%";
}

if ($course_year !== '') {
    $conditions[] = 'course_year = :course_year';
    $parameters['course_year'] = $course_year;
}

if ($semester !== '') {
    $conditions[] = 'semester = :semester';
    $parameters['semester'] = $semester;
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

    $subjects = [];
    $count = 0;
    $allpages = 1;
    $page = 1;

    $messages = array_merge($messages, take_flash() ?? []);

    return;
}

$query = db()->prepare("SELECT COUNT(*) FROM SUBJECT $where");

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

$allpages = max(1, (int)ceil($count / $subject_list));
$page = min($page, $allpages);

$query = db()->prepare(
    "SELECT * FROM SUBJECT
    $where
    ORDER BY ID_subject
    LIMIT :limit OFFSET :offset"
);

foreach ($parameters as $key => $value) {
    $query->bindValue(
        ':' . $key,
        $value,
        is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
    );
}

$query->bindValue(':limit', $subject_list, PDO::PARAM_INT);

$query->bindValue(':offset', ($page - 1) * $subject_list, PDO::PARAM_INT);

$query->execute();

$subjects = $query->fetchAll(PDO::FETCH_ASSOC);

[$previousUrl, $nextUrl] = page_urls($page, $allpages, $_GET);
