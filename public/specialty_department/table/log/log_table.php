<?php

require_once __DIR__ . '/../../helper_log.php';

function delete_specialty_departments(array $ids): int {
    require_role(['admin']);
    $pdo = db();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->beginTransaction();
    try {
        $marks = sql_marks($ids);
        $query = $pdo->prepare("DELETE FROM `SPECIALTY_DEPARTMENT` WHERE ID_specialty_department IN ($marks)");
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
        $arr[$i]['department_name'] = $row['department_name'] ?? 'Невідомо';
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
        redirect('/specialty_department/table/html/specialty_department.php');
        exit;
    }

    $ids = array_values(array_unique($ids));
    try {
        $marks = sql_marks($ids);
        $query = db()->prepare(
            "SELECT sd.*, sp.name AS specialty_name, d.name AS department_name
            FROM SPECIALTY_DEPARTMENT sd
            LEFT JOIN SPECIALTY sp ON sp.ID_specialty = sd.ID_specialty
            LEFT JOIN DEPARTMENT d ON d.ID_department = sd.ID_department
            WHERE sd.ID_specialty_department IN ($marks) ORDER BY sd.ID_specialty_department"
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
        redirect('/specialty_department/table/html/specialty_department.php');
        exit;
    }

    $confirmation = bin2hex(random_bytes(24));
    $_SESSION['specialty_department_delete'] = [
        'ids' => $ids,
        'token' => $confirmation,
        'expires' => time() + 600
    ];
    $show_delete = true;
    $messages = take_flash();
    return;
}

if ($method === 'POST' && $action === 'delete') {
    $pending = $_SESSION['specialty_department_delete'] ?? null;
    $confirmation = $_POST['confirmation'] ?? '';
    if (!is_array($pending) || !is_string($confirmation)
        || !isset($pending['token'], $pending['expires'], $pending['ids'])
        || !hash_equals($pending['token'], $confirmation)
        || $pending['expires'] <= time()) {
        flash('fail', 'Підтвердження застаріло. Виберіть записів повторно.');
        redirect('/specialty_department/table/html/specialty_department.php');
        exit;
    }

    unset($_SESSION['specialty_department_delete']);

    try {
        $deleted = delete_specialty_departments($pending['ids']);
        flash('success', 'Видалено записів: ' . $deleted);
    } catch (Throwable $e) {
        error_log($e->getMessage());
        flash('fail', 'Не вдалося видалити весь список. Перевірте пов’язані записи.');
    }

    redirect('/specialty_department/table/html/specialty_department.php');
    exit;
}

$page = max(1, (int)($_GET['page'] ?? 1));
$specialty_department_list = 10;

$where = '';
$parameters = [];
$conditions = [];

$type = (string)($_GET['type'] ?? 'start');

$messages = take_flash() ?? [];

[$id_specialty, $id_department, $description, $options] = filter_data(false);

if ($id_specialty !== '') {
    $conditions[] = 'sd.ID_specialty = :id_specialty';
    $parameters['id_specialty'] = $id_specialty;
}

if ($id_department !== '') {
    $conditions[] = 'sd.ID_department = :id_department';
    $parameters['id_department'] = $id_department;
}

if ($description !== '') {
    $conditions[] = 'sd.description LIKE :description';
    $parameters['description'] = "%$description%";
}

if (!empty($conditions)) {
    $where = 'WHERE ' . implode(' AND ', $conditions);
}

if ($type === 'filter' && empty($where)) {

    flash('fail', "Задайте хоча б один параметр фільтрації.");

    $specialty_departments = [];
    $count = 0;
    $allpages = 1;
    $page = 1;

    $messages = array_merge($messages, take_flash() ?? []);

    return;
}

$query = db()->prepare("SELECT COUNT(*) FROM SPECIALTY_DEPARTMENT sd $where");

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

$allpages = max(1, (int)ceil($count / $specialty_department_list));
$page = min($page, $allpages);

$query = db()->prepare(
    "SELECT sd.*, sp.name AS specialty_name, d.name AS department_name
    FROM SPECIALTY_DEPARTMENT sd
    LEFT JOIN SPECIALTY sp ON sp.ID_specialty = sd.ID_specialty
    LEFT JOIN DEPARTMENT d ON d.ID_department = sd.ID_department
    $where
    ORDER BY sd.ID_specialty_department
    LIMIT :limit OFFSET :offset"
);

foreach ($parameters as $key => $value) {
    $query->bindValue(
        ':' . $key,
        $value,
        is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
    );
}

$query->bindValue(':limit', $specialty_department_list, PDO::PARAM_INT);

$query->bindValue(':offset', ($page - 1) * $specialty_department_list, PDO::PARAM_INT);

$query->execute();

$specialty_departments = $query->fetchAll(PDO::FETCH_ASSOC);
$specialty_departments = format_rows($specialty_departments);

[$previousUrl, $nextUrl] = page_urls($page, $allpages, $_GET);
