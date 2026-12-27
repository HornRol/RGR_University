<?php

require_once __DIR__ . '/../../helper_log.php';

function delete_groups(array $ids): int {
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
                WHERE ID_student IN (
                    SELECT ID_student FROM STUDENT
                    WHERE ID_group IN ($marks)
                )
            )
        ");
        $query->execute($ids);

        $query = $pdo->prepare("
            DELETE FROM `ATTENDANCE`
            WHERE ID_student IN (
                SELECT ID_student FROM STUDENT
                WHERE ID_group IN ($marks)
            )
        ");
        $query->execute($ids);

        $query = $pdo->prepare("DELETE FROM `STUDENT` WHERE ID_group IN ($marks)");
        $query->execute($ids);

        $query = $pdo->prepare("DELETE FROM `GROUP` WHERE ID_group IN ($marks)");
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
        $arr[$i]['specialty_name'] = $row['specialty_name'] ?? 'Невідомо';
    }
    return $arr;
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
        redirect('/group/table/html/group.php');
        exit;
    }

    $ids = array_values(array_unique($ids));
    try {
        $marks = sql_marks($ids);
        $query = db()->prepare(
            "SELECT g.*, sp.name AS specialty_name
            FROM `GROUP` g
            LEFT JOIN SPECIALTY sp ON sp.ID_specialty = g.ID_specialty
            WHERE g.ID_group IN ($marks) ORDER BY g.ID_group"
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
        redirect('/group/table/html/group.php');
        exit;
    }

    $confirmation = bin2hex(random_bytes(24));
    $_SESSION['group_delete'] = [
        'ids' => $ids,
        'token' => $confirmation,
        'expires' => time() + 600
    ];
    $show_delete = true;
    $messages = take_flash();
    return;
}

if ($method === 'POST' && $action === 'delete') {
    $pending = $_SESSION['group_delete'] ?? null;
    $confirmation = $_POST['confirmation'] ?? '';
    if (!is_array($pending) || !is_string($confirmation)
        || !isset($pending['token'], $pending['expires'], $pending['ids'])
        || !hash_equals($pending['token'], $confirmation)
        || $pending['expires'] <= time()) {
        flash('fail', 'Підтвердження застаріло. Виберіть записів повторно.');
        redirect('/group/table/html/group.php');
        exit;
    }

    unset($_SESSION['group_delete']);

    try {
        $deleted = delete_groups($pending['ids']);
        flash('success', 'Видалено записів: ' . $deleted);
    } catch (Throwable $e) {
        error_log($e->getMessage());
        flash('fail', 'Не вдалося видалити весь список. Перевірте пов’язані записи.');
    }

    redirect('/group/table/html/group.php');
    exit;
}

$page = max(1, (int)($_GET['page'] ?? 1));
$group_list = 10;

$where = '';
$parameters = [];
$conditions = [];

$type = (string)($_GET['type'] ?? 'start');

$messages = take_flash() ?? [];

[$group_name, $id_specialty, $enrollment_year, $comment, $options] = filter_data(false);

if ($group_name !== '') {
    $conditions[] = 'g.group_name = :group_name';
    $parameters['group_name'] = $group_name;
}

if ($id_specialty !== '') {
    $conditions[] = 'g.ID_specialty = :id_specialty';
    $parameters['id_specialty'] = $id_specialty;
}

if ($enrollment_year !== '') {
    $conditions[] = 'g.enrollment_year = :enrollment_year';
    $parameters['enrollment_year'] = $enrollment_year;
}

if ($comment !== '') {
    $conditions[] = 'g.comment LIKE :comment';
    $parameters['comment'] = "%$comment%";
}

if (!empty($conditions)) {
    $where = 'WHERE ' . implode(' AND ', $conditions);
}

if ($type === 'filter' && empty($where)) {

    flash('fail', "Задайте хоча б один параметр фільтрації.");

    $groups = [];
    $count = 0;
    $allpages = 1;
    $page = 1;

    $messages = array_merge($messages, take_flash() ?? []);

    return;
}

$query = db()->prepare("SELECT COUNT(*) FROM `GROUP` g $where");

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

$allpages = max(1, (int)ceil($count / $group_list));
$page = min($page, $allpages);

$query = db()->prepare(
    "SELECT g.*, sp.name AS specialty_name
    FROM `GROUP` g
    LEFT JOIN SPECIALTY sp ON sp.ID_specialty = g.ID_specialty
    $where
    ORDER BY g.ID_group
    LIMIT :limit OFFSET :offset"
);

foreach ($parameters as $key => $value) {
    $query->bindValue(
        ':' . $key,
        $value,
        is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
    );
}

$query->bindValue(':limit', $group_list, PDO::PARAM_INT);

$query->bindValue(':offset', ($page - 1) * $group_list, PDO::PARAM_INT);

$query->execute();

$groups = $query->fetchAll(PDO::FETCH_ASSOC);
$groups = format_rows($groups);

[$previousUrl, $nextUrl] = page_urls($page, $allpages, $_GET);
