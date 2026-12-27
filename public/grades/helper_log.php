<?php

require_once __DIR__ . '/../../src/helper_log.php';

function delete_grades(array $ids): int {
    $actor = require_role(['admin', 'teacher']);
    $pdo = db();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $marks = sql_marks($ids);
    $pdo->beginTransaction();
    try {
        if ($actor['role'] === 'teacher') {
            $check = $pdo->prepare("SELECT g.ID_grade FROM GRADES g
                JOIN ATTENDANCE a ON a.ID_attendance=g.ID_attendance
                JOIN SCHEDULE s ON s.ID_schedule=a.ID_schedule
                WHERE g.ID_grade IN ($marks) AND s.ID_teacher=? FOR UPDATE");
            $check->execute([...$ids, $actor['ID_teacher']]);
            if (count($check->fetchAll()) !== count($ids)) {
                throw new DomainException();
            }
        }
        $query = $pdo->prepare("DELETE FROM `GRADES` WHERE ID_grade IN ($marks)");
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

function option_data(string $variable, string $selected = '', bool $filter = false,
                string $group = '', string $student = ''): array {
    if ($variable === 'ID_group') {
        $q = db()->prepare('SELECT ID_group, group_name FROM `GROUP` ORDER BY group_name');
        $q->execute();
    } elseif ($variable === 'ID_student') {
        if ($group === '') {
            return ['items' => [], 'selected' => $selected];
        }
        $q = db()->prepare(
            "SELECT ID_student, CONCAT_WS(' ', last_name, first_name, patronymic)
             FROM STUDENT WHERE ID_group = ?
             ORDER BY last_name, first_name, ID_student"
        );
        $q->execute([$group]);
    } elseif ($variable === 'ID_attendance') {
        if ($group === '' || $student === '') {
            return ['items' => [], 'selected' => $selected];
        }
        $sql = "SELECT a.ID_attendance,
                       CONCAT_WS(' · ', sub.name, s.lesson_type, s.lesson_date, s.lesson_time,
                                 CONCAT_WS(' ', t.last_name, t.first_name, t.patronymic),
                                 IF(a.is_present = 1, 'Присутній', 'Відсутній'))
                FROM ATTENDANCE a
                JOIN STUDENT st ON st.ID_student = a.ID_student
                JOIN SCHEDULE s ON s.ID_schedule = a.ID_schedule
                JOIN SUBJECT sub ON sub.ID_subject = s.ID_subject
                JOIN TEACHER t ON t.ID_teacher = s.ID_teacher
                WHERE st.ID_group = ? AND st.ID_student = ?";
        if ($filter) {
            $sql .= ' AND a.ID_attendance IN (SELECT ID_attendance FROM GRADES)';
        } else {
            $sql .= ' AND s.ID_group = st.ID_group';
        }
        $sql .= ' ORDER BY s.lesson_date, s.lesson_time, a.ID_attendance';
        $q = db()->prepare($sql);
        $q->execute([$group, $student]);
    } else {
        throw new InvalidArgumentException('Недозволений стовпець');
    }

    $arr = $q->fetchAll(PDO::FETCH_KEY_PAIR);
    if (!$arr && $variable === 'ID_student') {
        return ['empty' => 'У групі немає студентів'];
    }
    if (!$arr && $variable === 'ID_attendance') {
        return ['empty' => 'Немає доступних занять'];
    }

    return ['items' => $arr, 'selected' => $selected];
}

function valid(array &$record, ?int $id = null, ?array $input = null): ?array {
    $hasErrors = false;
    $data = [];
    foreach (['ID_group', 'ID_student', 'ID_attendance', 'score', 'grade_type', 'updated_at', 'description'] as $field) {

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

    if (filter_var($data['ID_group'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]) === false) {
        flash('fail', 'Виберіть групу.', 'ID_group');
        $hasErrors = true;
    } elseif (!preg_match('/^[1-9][0-9]{0,9}$/D', $data['ID_student'])) {
        flash('fail', 'Виберіть студента цієї групи.', 'ID_student');
        $hasErrors = true;
    } else {
        $query = db()->prepare('SELECT 1 FROM STUDENT WHERE ID_group = ? AND ID_student = ?');
        $query->execute([$data['ID_group'], $data['ID_student']]);
        if (!$query->fetchColumn()) {
            flash('fail', 'Студент не належить до цієї групи.', 'ID_student');
            $hasErrors = true;
        } elseif (!preg_match('/^[1-9][0-9]{0,9}$/D', $data['ID_attendance'])) {
            flash('fail', 'Виберіть заняття студента.', 'ID_attendance');
            $hasErrors = true;
        } else {
            $query = db()->prepare(
                'SELECT 1 FROM ATTENDANCE a
                 JOIN SCHEDULE s ON s.ID_schedule = a.ID_schedule
                 WHERE a.ID_attendance = ? AND a.ID_student = ? AND s.ID_group = ?'
            );
            $query->execute([$data['ID_attendance'], $data['ID_student'], $data['ID_group']]);
            if (!$query->fetchColumn()) {
                flash('fail', 'Заняття не відповідає групі або студенту.', 'ID_attendance');
                $hasErrors = true;
            }
        }
    }
    unset($data['ID_group'], $data['ID_student']);

    $data['score'] = str_replace(',', '.', $data['score']);

    if ($data['score'] === '' ||
        !preg_match('/^[0-9]{1,3}([.][0-9]{1,2})?$/D', $data['score']) ||
        (float)$data['score'] > 100) {
        flash('fail', 'Перевірте формат поля «Бал».', 'score');
        $hasErrors = true;
    }

    if ($data['grade_type'] === '' ||
        mb_strlen($data['grade_type'], 'UTF-8') > 30) {
        flash('fail', 'Перевірте формат поля «Тип оцінки».', 'grade_type');
        $hasErrors = true;
    }

    $data['updated_at'] = str_replace('T', ' ', $data['updated_at']);
    if (strlen($data['updated_at']) === 16) {
        $data['updated_at'] .= ':00';
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $data['updated_at']);

    if ($data['updated_at'] !== '' && (!$date ||
        $date->format('Y-m-d H:i:s') !== $data['updated_at'] ||
        (int)$date->format('Y') < 1000)) {
        flash('fail', 'Перевірте формат поля «Дата й час оновлення».', 'updated_at');
        $hasErrors = true;
    }
    if ($data['updated_at'] === '') {
        $data['updated_at'] = null;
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

    $sql = 'SELECT 1 FROM `GRADES`
            WHERE ID_attendance = :ID_attendance
              AND score = :score
              AND grade_type = :grade_type';

    $parameters = [
        'ID_attendance' => $data['ID_attendance'],
        'score' => $data['score'],
        'grade_type' => $data['grade_type']
    ];

    if ($id !== null) {
        $sql .= ' AND ID_grade <> :id';
        $parameters['id'] = $id;
    }

    $query = db()->prepare($sql . ' LIMIT 1');
    $query->execute($parameters);

    if ($query->fetchColumn()) {
        flash('fail', 'Для цього студента на цьому занятті вже є така оцінка цього типу.');
        return null;
    }

    return $data;
}

function filter_data(bool $showOptions = false): array {
    $id_attendance = trim((string)($_GET['id_attendance'] ?? $_GET['ID_attendance'] ?? ''));
    $score = trim((string)($_GET['score'] ?? ''));
    $grade_type = trim((string)($_GET['grade_type'] ?? ''));
    $updated_at = trim((string)($_GET['updated_at'] ?? ''));
    $description = trim((string)($_GET['description'] ?? ''));

    $group = trim((string)($_GET['ID_group'] ?? ''));
    $student = trim((string)($_GET['ID_student'] ?? ''));
    if (($_GET['refresh'] ?? '') === 'students') {
        $student = '';
        $id_attendance = '';
    } elseif (($_GET['refresh'] ?? '') === 'lessons') {
        $id_attendance = '';
    }

    $options = [];

    if ($showOptions) {
        $options['ID_group'] = option_data('ID_group', $group, true);
        $options['ID_student'] = option_data('ID_student', $student, true, $group);
        $options['ID_attendance'] = option_data('ID_attendance', $id_attendance, true, $group, $student);
    }

    return [$id_attendance, $score, $grade_type, $updated_at, $description, $group, $student, $options];
}

function edit_grade(array $data): PDOStatement {
    $actor = require_role(['admin', 'teacher']);
    if ($actor['role'] === 'teacher') {
        assert_teacher_write('edit_grade', $data, $actor);
    }
    $sql = 'UPDATE GRADES SET
        ID_attendance = :ID_attendance,
        score = :score,
        grade_type = :grade_type,
        updated_at = :updated_at,
        description = :description
        WHERE ID_grade = :id';

    $result = db()->prepare($sql);

    if (!$result->execute($data)) {
        throw new PDOException('Помилка редагування запису.');
    }
    return $result;
}

function create_grade(array $data): PDOStatement {
    $actor = require_role(['admin', 'teacher']);
    if ($actor['role'] === 'teacher') {
        assert_teacher_write('create_grade', $data, $actor);
    }
    $sql = 'INSERT INTO GRADES
        (ID_attendance, score, grade_type, updated_at, description)
        VALUES
        (:ID_attendance, :score, :grade_type, :updated_at, :description)';

    $result = db()->prepare($sql);

    if (!$result->execute($data)) {
        throw new PDOException('Помилка створення запису.');
    }
    return $result;
}

function refresh_grade_form(array &$record, string $method): bool {
    $refresh = $method === 'POST' && in_array($_POST['refresh'] ?? '', ['students', 'lessons'], true);
    if ($refresh) {
        foreach (['ID_group', 'ID_student', 'score', 'grade_type', 'updated_at', 'description'] as $field) {
            $record[$field] = is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
        }
        if ($_POST['refresh'] === 'students') {
            $record['ID_student'] = '';
        }
    }

    return $refresh;
}

function form_options(array|false $record): array {
    $options = [];

    $notFound = http_response_code() === 404;
    if (!$notFound) {
        $options['ID_group'] = option_data('ID_group', ($record['ID_group'] ?? ''), false);
        $options['ID_student'] = option_data('ID_student', (string)($record['ID_student'] ?? ''), false, ($record['ID_group'] ?? ''));
        $options['ID_attendance'] = option_data('ID_attendance', (string)($record['ID_attendance'] ?? ''), false, ($record['ID_group'] ?? ''), (string)($record['ID_student'] ?? ''));
    }

    return [$notFound, $options];
}

function teacher_lessons(int $teacher, ?int $id): array {
    $params = [$teacher];
    $sql = "SELECT a.ID_attendance AS choice, a.ID_attendance, a.ID_student, s.ID_group,
                   NOW() AS stamp, CONCAT_WS(' · ', s.lesson_date, s.lesson_time, sub.name, gr.group_name,
                   CONCAT_WS(' ', st.last_name, st.first_name, st.patronymic)) AS label";
    if ($id !== null) {
        $sql .= ', g.score, g.grade_type, g.description';
    }

    $sql .= ' FROM ATTENDANCE a
              JOIN SCHEDULE s ON s.ID_schedule = a.ID_schedule
              JOIN STUDENT st ON st.ID_student = a.ID_student AND st.ID_group = s.ID_group
              JOIN SUBJECT sub ON sub.ID_subject = s.ID_subject
              JOIN `GROUP` gr ON gr.ID_group = s.ID_group';

    if ($id !== null) {
        $sql .= ' JOIN GRADES g ON g.ID_attendance = a.ID_attendance';
    }

    $sql .= ' WHERE s.ID_teacher = ?';
    if ($id !== null) {
        $sql .= ' AND g.ID_grade = ?';
        $params[] = $id;
    }

    $sql .= ' ORDER BY s.lesson_date DESC, s.lesson_time, st.last_name, st.first_name';
    return db_select($sql, $params)->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
}

function teacher_fields(array $lesson, array $input): array {
    return [
        'ID_group' => (string)$lesson['ID_group'],
        'ID_student' => (string)$lesson['ID_student'],
        'ID_attendance' => (string)$lesson['ID_attendance'],
        'score' => $input['score'] ?? '',
        'grade_type' => $input['grade_type'] ?? '',
        'updated_at' => $lesson['stamp'],
        'description' => $lesson['description'] ?? ''
    ];
}
