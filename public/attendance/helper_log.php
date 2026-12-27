<?php

require_once __DIR__ . '/../../src/helper_log.php';

function option_data(string $variable, string $selected = '', bool $filter = false): array {
    if ($variable === 'ID_student') {
        if ($filter) {
            $q = db()->prepare(
                "SELECT ID_student,
                        CONCAT_WS(' · ', CONCAT_WS(' ', last_name, first_name, patronymic), gr.group_name)
                 FROM STUDENT st
                 JOIN `GROUP` gr ON gr.ID_group = st.ID_group
                 WHERE ID_student IN (SELECT DISTINCT ID_student FROM ATTENDANCE)
                 ORDER BY last_name, first_name, patronymic"
            );
        } else {
            $q = db()->prepare(
                "SELECT ID_student,
                        CONCAT_WS(' · ', CONCAT_WS(' ', last_name, first_name, patronymic), gr.group_name)
                 FROM STUDENT st
                 JOIN `GROUP` gr ON gr.ID_group = st.ID_group
                 ORDER BY last_name, first_name, patronymic"
            );
        }
    } else if ($variable === 'ID_schedule') {
        if ($filter) {
            $q = db()->prepare(
                "SELECT s.ID_schedule,
                        CONCAT_WS(' · ', sub.name, COALESCE(gr.group_name, 'Без групи'),
                                  s.lesson_date, s.lesson_time, s.lesson_type,
                                  CONCAT_WS(' ', t.last_name, t.first_name, t.patronymic))
                 FROM SCHEDULE s
                 JOIN SUBJECT sub ON sub.ID_subject = s.ID_subject
                 LEFT JOIN `GROUP` gr ON gr.ID_group = s.ID_group
                 JOIN TEACHER t ON t.ID_teacher = s.ID_teacher
                 WHERE s.ID_schedule IN (SELECT DISTINCT ID_schedule FROM ATTENDANCE)
                 ORDER BY s.lesson_date, s.lesson_time, sub.name, s.ID_schedule"
            );
        } else {
            $q = db()->prepare(
                "SELECT s.ID_schedule,
                        CONCAT_WS(' · ', sub.name, COALESCE(gr.group_name, 'Без групи'),
                                  s.lesson_date, s.lesson_time, s.lesson_type,
                                  CONCAT_WS(' ', t.last_name, t.first_name, t.patronymic))
                 FROM SCHEDULE s
                 JOIN SUBJECT sub ON sub.ID_subject = s.ID_subject
                 LEFT JOIN `GROUP` gr ON gr.ID_group = s.ID_group
                 JOIN TEACHER t ON t.ID_teacher = s.ID_teacher
                 ORDER BY s.lesson_date, s.lesson_time, sub.name, s.ID_schedule"
            );
        }
    } else {
        throw new InvalidArgumentException('Недозволений стовпець');
    }

    $q->execute();
    $arr = $q->fetchAll(PDO::FETCH_KEY_PAIR);

    return ['items' => $arr, 'selected' => $selected];
}

function valid(array &$record, ?int $id = null, ?array $input = null): ?array {
    $hasErrors = false;
    $data = [];
    foreach (['ID_student', 'ID_schedule', 'is_present', 'description'] as $field) {

        $value = ($input ?? $_POST)[$field] ?? '';

        if (!is_string($value) || str_contains($value, chr(0))) {
            $hasErrors = true;
            flash('fail', 'Некоректний формат поля.', $field);
            $data[$field] = '';
            continue;
        }

        $data[$field] = trim($value);
    }

    $record = $data;

    if ($hasErrors) {
        return null;
    }

    if ($data['ID_student'] === '' ||
        filter_var($data['ID_student'], FILTER_VALIDATE_INT, ['options' => ['min_range' => -2147483648, 'max_range' => 2147483647]]) === false) {
        flash('fail', 'Перевірте формат поля «Студент».', 'ID_student');
        $hasErrors = true;
    } else {
        $query = db()->prepare('SELECT 1 FROM `STUDENT` WHERE ID_student = ?');
        $query->execute([$data['ID_student']]);
        if (!$query->fetchColumn()) {
            flash('fail', 'Виберіть наявний запис для поля «Студент».', 'ID_student');
            $hasErrors = true;
        }
    }

    if ($data['ID_schedule'] === '' ||
        filter_var($data['ID_schedule'], FILTER_VALIDATE_INT, ['options' => ['min_range' => -2147483648, 'max_range' => 2147483647]]) === false) {
        flash('fail', 'Перевірте формат поля «Заняття».', 'ID_schedule');
        $hasErrors = true;
    } else {
        $query = db()->prepare('SELECT 1 FROM `SCHEDULE` WHERE ID_schedule = ?');
        $query->execute([$data['ID_schedule']]);
        if (!$query->fetchColumn()) {
            flash('fail', 'Виберіть наявний запис для поля «Заняття».', 'ID_schedule');
            $hasErrors = true;
        }
    }

    if ($data['is_present'] === '' ||
        !in_array($data['is_present'], ['0', '1'], true)) {
        flash('fail', 'Перевірте формат поля «Присутність».', 'is_present');
        $hasErrors = true;
    }

    if ($data['description'] !== '' && (strlen($data['description']) > 65535)) {
        flash('fail', 'Перевірте формат поля «Опис».', 'description');
        $hasErrors = true;
    }
    if ($data['description'] === '') {
        $data['description'] = null;
    }

    if ($hasErrors) {
        return null;
    }

    $sql = 'SELECT 1 FROM `ATTENDANCE`
            WHERE ID_student = :ID_student
              AND ID_schedule = :ID_schedule
              AND is_present = :is_present';

    $parameters = [
        'ID_student' => $data['ID_student'],
        'ID_schedule' => $data['ID_schedule'],
        'is_present' => $data['is_present']
    ];

    if ($id !== null) {
        $sql .= ' AND ID_attendance <> :id';
        $parameters['id'] = $id;
    }

    $query = db()->prepare($sql . ' LIMIT 1');
    $query->execute($parameters);

    if ($query->fetchColumn()) {
        flash('fail', 'Відвідування цього заняття для студента вже записано.', 'ID_schedule');
        return null;
    }

    return $data;
}

function filter_data(bool $showOptions = false): array {
    $id_student = trim((string)($_GET['id_student'] ?? $_GET['ID_student'] ?? ''));
    $id_schedule = trim((string)($_GET['id_schedule'] ?? $_GET['ID_schedule'] ?? ''));
    $is_present = trim((string)($_GET['is_present'] ?? ''));
    $description = trim((string)($_GET['description'] ?? ''));

    $options = [];

    if ($showOptions) {
        $options['ID_student'] = option_data('ID_student', $id_student, true);
        $options['ID_schedule'] = option_data('ID_schedule', $id_schedule, true);
    }

    return [$id_student, $id_schedule, $is_present, $description, $options];
}

function edit_attendance(array $data): PDOStatement {
    $actor = require_role(['admin', 'teacher']);
    if ($actor['role'] === 'teacher') {
        assert_teacher_write('edit_attendance', $data, $actor);
    }
    $sql = 'UPDATE ATTENDANCE SET
        ID_student = :ID_student,
        ID_schedule = :ID_schedule,
        is_present = :is_present,
        description = :description
        WHERE ID_attendance = :id';

    $result = db()->prepare($sql);

    if (!$result->execute($data)) {
        throw new PDOException('Помилка редагування запису.');
    }
    return $result;
}

function create_attendance(array $data): PDOStatement {
    $actor = require_role(['admin', 'teacher']);
    if ($actor['role'] === 'teacher') {
        assert_teacher_write('create_attendance', $data, $actor);
    }
    $sql = 'INSERT INTO ATTENDANCE
        (ID_student, ID_schedule, is_present, description)
        VALUES
        (:ID_student, :ID_schedule, :is_present, :description)';

    $result = db()->prepare($sql);

    if (!$result->execute($data)) {
        throw new PDOException('Помилка створення запису.');
    }
    return $result;
}

function form_options(array|false $record): array {
    $options = [];

    $notFound = http_response_code() === 404;
    if (!$notFound) {
        $options['ID_student'] = option_data('ID_student', $record['ID_student'] ?? '');
        $options['ID_schedule'] = option_data('ID_schedule', $record['ID_schedule'] ?? '');
    }

    return [$notFound, $options];
}

function teacher_lessons(int $teacher, ?int $id): array {
    $params = [$teacher];
    $sql = "SELECT CONCAT(s.ID_schedule, '-', st.ID_student) AS choice,
                   s.ID_schedule, st.ID_student, a.is_present, a.description,
                   CONCAT_WS(' · ', s.lesson_date, s.lesson_time, sub.name, gr.group_name,
                   CONCAT_WS(' ', st.last_name, st.first_name, st.patronymic)) AS label
            FROM SCHEDULE s
            JOIN STUDENT st ON st.ID_group = s.ID_group
            JOIN `GROUP` gr ON gr.ID_group = s.ID_group
            JOIN SUBJECT sub ON sub.ID_subject = s.ID_subject
            LEFT JOIN ATTENDANCE a ON a.ID_schedule = s.ID_schedule AND a.ID_student = st.ID_student
            WHERE s.ID_teacher = ?";

    if ($id === null) {
        $sql .= ' AND a.ID_attendance IS NULL';
    } else {
        $sql .= ' AND a.ID_attendance = ?';
        $params[] = $id;
    }

    $sql .= ' ORDER BY s.lesson_date DESC, s.lesson_time, st.last_name, st.first_name';
    return db_select($sql, $params)->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
}

function teacher_fields(array $lesson, array $input): array {
    return [
        'ID_schedule' => (string)$lesson['ID_schedule'],
        'ID_student' => (string)$lesson['ID_student'],
        'is_present' => $input['is_present'] ?? '',
        'description' => $lesson['description'] ?? ''
    ];
}
