<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && !defined('APP_BOOTSTRAPPED')) {
    http_response_code(500);
    exit;
}

require_once __DIR__ . '/db.php';

function h(?string $variable): string {
    return htmlspecialchars((string)$variable, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function flash(string $type, string $text, ?string $field = null): void {
    $_SESSION['flash'][] = ['type' => $type, 'text' => $text, 'field' => $field];
}

function take_flash(): array {
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_token_check(): void {
    if (in_array(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), ['GET', 'HEAD', 'OPTIONS'], true)) {
        return;
    }

    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    $session_token = $_SESSION['csrf_token'] ?? '';

    if (!is_string($token) || !is_string($session_token)
        || empty($token) || empty($session_token)
        || !hash_equals($session_token, $token)) {
        header('HTTP/1.1 419 Page Expired');
        exit('419 Page Expired');
    }
}

function current_user(): ?array {
    static $cached = null;

    if ($cached !== null && $cached['ID_user'] == ($_SESSION['uid'] ?? null)) {
        return $cached;
    }

    if (!isset($_SESSION['uid'])) {
        return null;
    }

    $stmt = db()->prepare('SELECT ID_user, login, role, ID_teacher, ID_student FROM APP_USERS WHERE ID_user = ?');
    $stmt->execute([(int)$_SESSION['uid']]);
    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['uid']);
        return null;
    }

    return $cached = $user;
}

function forbidden(): never {
    http_response_code(403);
    exit('403 — Доступ заборонено.');
}

function role_label(string $role): string {
    return match ($role) {
        'admin' => 'Адміністратор', 'teacher' => 'Викладач',
        'student' => 'Студент', default => 'Очікує підтвердження'
    };
}

function require_role(array $roles): array {
    $account = current_user();

    if (!$account) {
        redirect('/login/html/login.php');
    }

    if (!in_array($account['role'], $roles, true)) {
        forbidden();
    }

    if ($account['role'] === 'teacher' && !$account['ID_teacher']) {
        forbidden();
    }

    if ($account['role'] === 'student' && !$account['ID_student']) {
        forbidden();
    }

    return $account;
}

function assert_teacher_write(string $operation, array $data, array $actor): void {
    if (!db()->inTransaction()) {
        throw new LogicException('Потрібна транзакція.');
    }

    $teacher = $actor['ID_teacher'];

    if ($operation === 'create_grade' || $operation === 'edit_grade') {
        $ok = db_select('SELECT a.ID_attendance FROM ATTENDANCE a
            JOIN SCHEDULE s ON s.ID_schedule=a.ID_schedule
            WHERE a.ID_attendance=? AND s.ID_teacher=? FOR UPDATE',
            [$data['ID_attendance'], $teacher])->fetchColumn();

        if ($operation === 'edit_grade') {
            $ok = $ok && db_select('SELECT ID_grade FROM GRADES
                WHERE ID_grade=? AND ID_attendance=? FOR UPDATE',
                [$data['id'], $data['ID_attendance']])->fetchColumn();
        }
    } elseif ($operation === 'create_attendance' || $operation === 'edit_attendance') {
        $ok = db_select('SELECT s.ID_schedule FROM SCHEDULE s
            JOIN STUDENT st ON st.ID_group=s.ID_group
            WHERE s.ID_schedule=? AND st.ID_student=? AND s.ID_teacher=? FOR UPDATE',
            [$data['ID_schedule'], $data['ID_student'], $teacher])->fetchColumn();

        if ($operation === 'edit_attendance') {
            $ok = $ok && db_select('SELECT ID_attendance FROM ATTENDANCE
                WHERE ID_attendance=? AND ID_student=? AND ID_schedule=? FOR UPDATE',
                [$data['id'], $data['ID_student'], $data['ID_schedule']])->fetchColumn();
        }
    } else {
        throw new LogicException('Невідома операція.');
    }

    if (!$ok) {
        throw new DomainException();
    }
}

function sql_marks(array $ids): string {
    if (!$ids) {
        throw new InvalidArgumentException('Порожній список.');
    }
    return implode(',', array_fill(0, count($ids), '?'));
}

function selected_ids(array $ids): ?array {
    if (count($ids) === 0) {
        return null;
    }

    $id_arr = [];

    foreach ($ids as $id) {
        $id_a = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        if ($id_a === false) {
            flash('fail', 'Виберіть коректний ID.');
            return null;
        }
        $id_arr[] = $id_a;
    }

    return $id_arr;
}

function next_page_url(int $page, array $parameters): string {
    $parameters['page'] = $page + 1;
    return '?' . http_build_query($parameters);
}

function prev_page_url(int $page, array $parameters): string {
    $parameters['page'] = max(1, $page - 1);
    return '?' . http_build_query($parameters);
}

function page_urls(int $page, int $allpages, array $parameters): array {
    $previousUrl = $page > 1 ? prev_page_url($page, $parameters) : null;
    $nextUrl = $page < $allpages ? next_page_url($page, $parameters) : null;

    return [$previousUrl, $nextUrl];
}

function form_state(string $tableUrl): array {
    $record = [];
    $messages = take_flash();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $action = $method === 'POST' ? ($_POST['type'] ?? '') : ($_GET['type'] ?? 'create');
    $editing = $action === 'edit';
    $creating = $action === 'create';

    if (!$editing && !$creating) {
        redirect($tableUrl);
    }

    return [$record, $messages, $method, $editing, $creating];
}

function teacher_form(string $section, bool $editing, string $method): array {
    $teacher = require_role(['teacher'])['ID_teacher'];
    $tableUrl = "/$section/table/html/$section.php";
    $id = null;

    if ($editing) {
        $raw = $method === 'POST' ? ($_POST['selected_id'] ?? []) : ($_GET['selected_id'] ?? []);
        $ids = is_array($raw) ? selected_ids($raw) : null;

        if (!$ids || count($ids) !== 1) {
            flash('fail', 'Виберіть один запис для редагування.');
            redirect($tableUrl);
        }

        $id = $ids[0];
    }

    $options = teacher_lessons((int)$teacher, $id);

    if ($editing && !$options) {
        forbidden();
    }

    $choice = $editing ? array_key_first($options) : ($_POST['lesson'] ?? '');
    $record = $editing ? $options[$choice] : [];

    if ($method === 'POST') {
        if (!is_scalar($choice) || !isset($options[$choice])) {
            flash('fail', 'Виберіть доступне заняття та студента.');
        } else {
            $lesson = $options[$choice];
            $fields = teacher_fields($lesson, $_POST);
            $data = valid($record, $id, $fields);

            if ($data !== null) {
                save_teacher_record($section, $id, $data, $tableUrl);
            }
        }
    }

    $messages = take_flash();
    foreach ($messages as &$message) {
        $message['field'] = null;
    }
    unset($message);

    return [$id, $record, $messages, $options, is_scalar($choice) ? (string)$choice : ''];
}

function save_teacher_record(string $section, ?int $id, array $data, string $tableUrl): void {
    $pdo = db();
    $pdo->beginTransaction();

    try {
        if ($id !== null) {
            $data['id'] = $id;
        }

        if ($section === 'grades') {
            $id === null ? create_grade($data) : edit_grade($data);
        } else {
            $id === null ? create_attendance($data) : edit_attendance($data);
        }

        $pdo->commit();
        flash('success', 'Зміни збережено.');
        redirect($tableUrl);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if ($e instanceof DomainException) {
            forbidden();
        }

        error_log($e->getMessage());
        flash('fail', 'Не вдалося зберегти зміни. Перевірте актуальність запису.');
    }
}
