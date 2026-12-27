<?php

require_once __DIR__ . '/../../helper_log.php';

function delete_specialties(array $ids): int {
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
                    WHERE ID_group IN (
                        SELECT ID_group FROM `GROUP`
                        WHERE ID_specialty IN ($marks)
                    )
                )
            )
        ");
        $query->execute($ids);

        $query = $pdo->prepare("
            DELETE FROM `ATTENDANCE`
            WHERE ID_student IN (
                SELECT ID_student FROM STUDENT
                WHERE ID_group IN (
                    SELECT ID_group FROM `GROUP`
                    WHERE ID_specialty IN ($marks)
                )
            )
        ");
        $query->execute($ids);

        $query = $pdo->prepare("
            DELETE FROM `STUDENT`
            WHERE ID_group IN (
                SELECT ID_group FROM `GROUP`
                WHERE ID_specialty IN ($marks)
            )
        ");
        $query->execute($ids);

        $query = $pdo->prepare("DELETE FROM `GROUP` WHERE ID_specialty IN ($marks)");
        $query->execute($ids);

        $query = $pdo->prepare("DELETE FROM `SPECIALTY_DEPARTMENT` WHERE ID_specialty IN ($marks)");
        $query->execute($ids);

        $query = $pdo->prepare("DELETE FROM `SPECIALTY` WHERE ID_specialty IN ($marks)");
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
        flash('fail', 'Виберіть хочаб одну спеціальність.');
        redirect('/specialty/table/html/specialty.php');
        exit;
    }

    $ids = array_values(array_unique($ids));
    try {
        $marks = sql_marks($ids);
        $query = db()->prepare("SELECT * FROM SPECIALTY WHERE ID_specialty IN ($marks) ORDER BY ID_specialty");
        $query->execute($ids);
        $selected = $query->fetchAll(PDO::FETCH_ASSOC);
        if (count($selected) !== count($ids)) {
            throw new RuntimeException('Список змінився.');
        }
    } catch (Throwable $e) {
        error_log($e->getMessage());
        flash('fail', 'Не вдалося перевірити вибрані записи.');
        redirect('/specialty/table/html/specialty.php');
        exit;
    }

    $confirmation = bin2hex(random_bytes(24));
    $_SESSION['specialty_delete'] = [
        'ids' => $ids,
        'token' => $confirmation,
        'expires' => time() + 600
    ];
    $show_delete = true;
    $messages = take_flash();
    return;
}

if ($method === 'POST' && $action === 'delete') {
    $pending = $_SESSION['specialty_delete'] ?? null;
    $confirmation = $_POST['confirmation'] ?? '';
    if (!is_array($pending) || !is_string($confirmation)
        || !isset($pending['token'], $pending['expires'], $pending['ids'])
        || !hash_equals($pending['token'], $confirmation)
        || $pending['expires'] <= time()) {
        flash('fail', 'Підтвердження застаріло. Виберіть записів повторно.');
        redirect('/specialty/table/html/specialty.php');
        exit;
    }

    unset($_SESSION['specialty_delete']);

    try {
        $deleted = delete_specialties($pending['ids']);
        flash('success', 'Видалено записів: ' . $deleted);
    } catch (Throwable $e) {
        error_log($e->getMessage());
        flash('fail', 'Не вдалося видалити весь список. Перевірте пов’язані записи.');
    }

    redirect('/specialty/table/html/specialty.php');
    exit;
}

$page = max(1, (int)($_GET['page'] ?? 1));
$specialty_list = 10;

$where = '';
$parameters = [];
$conditions = [];

$type = (string)($_GET['type'] ?? 'start');

$messages = take_flash() ?? [];

[$id_specialty, $specialty_code, $name, $description, $options] = filter_data(false);

if ($id_specialty !== '') {
    $conditions[] = 'ID_specialty = :id_specialty';
    $parameters['id_specialty'] = $id_specialty;
}

if ($specialty_code !== '') {
    $conditions[] = 'specialty_code = :specialty_code';
    $parameters['specialty_code'] = $specialty_code;
}

if ($name !== '') {
    $conditions[] = 'name LIKE :name';
    $parameters['name'] = "%$name%";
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

    $specialties = [];
    $count = 0;
    $allpages = 1;
    $page = 1;

    $messages = array_merge($messages, take_flash() ?? []);

    return;
}

$query = db()->prepare("SELECT COUNT(*) FROM SPECIALTY $where");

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

$allpages = max(1, (int)ceil($count / $specialty_list));
$page = min($page, $allpages);

$query = db()->prepare(
    "SELECT * FROM SPECIALTY
    $where
    ORDER BY ID_specialty
    LIMIT :limit OFFSET :offset"
);

foreach ($parameters as $key => $value) {
    $query->bindValue(
        ':' . $key,
        $value,
        is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
    );
}

$query->bindValue(':limit', $specialty_list, PDO::PARAM_INT);

$query->bindValue(':offset', ($page - 1) * $specialty_list, PDO::PARAM_INT);

$query->execute();

$specialties = $query->fetchAll(PDO::FETCH_ASSOC);

[$previousUrl, $nextUrl] = page_urls($page, $allpages, $_GET);
