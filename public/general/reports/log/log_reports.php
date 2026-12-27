<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../../src/helper_log.php';

function date_filter(mixed $value): string {
    if (!is_string($value)) {
        throw new InvalidArgumentException('Некоректний формат дати.');
    }

    if ($value === '') {
        return '';
    }

    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

    if (!$d || $d->format('Y-m-d') !== $value || (int)$d->format('Y') < 1000) {
        throw new InvalidArgumentException('Невірна дата.');
    }

    return $value;
}

function report_data(string $kind, array $filters): array {
    $from = date_filter($filters['from'] ?? '');
    $to = date_filter($filters['to'] ?? '');

    if ($from && $to && $from > $to) {
        throw new InvalidArgumentException('Початкова дата має бути не пізніше кінцевої.');
    }

    $group = filter_var($filters['group'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

    if ($group === false) {
        throw new InvalidArgumentException('Некоректна група.');
    }

    $where = [];
    $p = [];

    if ($kind === 'subjects') {
        $hours = filter_var($filters['hours'] ?? 75, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 10000]]);

        if ($hours === false) {
            throw new InvalidArgumentException('Вкажіть обсяг від 0 до 10000 годин.');
        }

        $sql = 'SELECT name, total_hours, assessment_type FROM SUBJECT WHERE total_hours>=? ORDER BY total_hours DESC,name';
        $p = [$hours];
        $columns = ['Дисципліна', 'Кількість годин', 'Вид контролю'];
    } else {
        if ($from) {
            $where[] = 'sc.lesson_date>=?';
            $p[] = $from;
        }

        if ($to) {
            $where[] = 'sc.lesson_date<=?';
            $p[] = $to;
        }

        if ($group) {
            $where[] = 'st.ID_group=?';
            $p[] = $group;
        }

        $cond = $where ? ' AND ' . implode(' AND ', $where) : '';

        if ($kind === 'grades') {
            $sql = 'SELECT g.group_name, sub.name, COUNT(gr.ID_grade), ROUND(AVG(gr.score),2)
                FROM GRADES gr JOIN ATTENDANCE a ON a.ID_attendance=gr.ID_attendance
                JOIN STUDENT st ON st.ID_student=a.ID_student JOIN `GROUP` g ON g.ID_group=st.ID_group
                JOIN SCHEDULE sc ON sc.ID_schedule=a.ID_schedule JOIN SUBJECT sub ON sub.ID_subject=sc.ID_subject
                WHERE 1=1' . $cond . ' GROUP BY g.ID_group,g.group_name,sub.ID_subject,sub.name
                ORDER BY g.group_name,sub.name';
            $columns = ['Група', 'Дисципліна', 'Кількість оцінок', 'Середній бал'];
        } elseif ($kind === 'attendance') {
            $sql = 'SELECT g.group_name,COUNT(a.ID_attendance),SUM(a.is_present=1),SUM(a.is_present=0),
                ROUND(100*SUM(a.is_present=1)/COUNT(a.ID_attendance),2)
                FROM ATTENDANCE a JOIN STUDENT st ON st.ID_student=a.ID_student
                JOIN `GROUP` g ON g.ID_group=st.ID_group JOIN SCHEDULE sc ON sc.ID_schedule=a.ID_schedule
                WHERE 1=1' . $cond . ' GROUP BY g.ID_group,g.group_name ORDER BY g.group_name';
            $columns = ['Група', 'Відмітки', 'Присутній', 'Відсутній', 'Присутність, %'];
        } elseif ($kind === 'absences') {
            $sql = 'SELECT CONCAT_WS(" ",st.last_name,st.first_name,st.patronymic),g.group_name
                FROM STUDENT st JOIN `GROUP` g ON g.ID_group=st.ID_group
                WHERE EXISTS (SELECT 1 FROM ATTENDANCE a JOIN SCHEDULE sc ON sc.ID_schedule=a.ID_schedule
                    WHERE a.ID_student=st.ID_student AND a.is_present=0' . $cond . ')
                ORDER BY g.group_name,st.last_name,st.first_name';
            $columns = ['Студент', 'Група'];
        } else {
            throw new InvalidArgumentException('Невідомий звіт.');
        }
    }

    $q = db()->prepare($sql);
    $q->execute($p);
    return ['columns' => $columns, 'rows' => $q->fetchAll(PDO::FETCH_NUM)];
}

function safe_csv_cell(mixed $value): string {
    $s = (string)$value;

    if (preg_match('/^[\s]*[=+\-@]/u', $s)) {
        return "'" . $s;
    }

    return $s;
}

$kinds = [
    'grades' => 'Успішність за групами й предметами',
    'attendance' => 'Статистика відвідуваності',
    'absences' => 'Студенти з пропусками',
    'subjects' => 'Обсяг дисциплін'
];
$kind = is_string($_GET['kind'] ?? null) ? $_GET['kind'] : 'grades';

if (!array_key_exists($kind, $kinds)) {
    $kind = 'grades';
}

$filters = [
    'from' => $_GET['from'] ?? '',
    'to' => $_GET['to'] ?? '',
    'group' => $_GET['group'] ?? 0,
    'hours' => $_GET['hours'] ?? 75
];
$error = '';

try {
    $data = report_data($kind, $filters);
} catch (InvalidArgumentException $e) {
    $data = [
        'columns' => [],
        'rows' => []
    ];
    $error = $e->getMessage();
}

if (($_GET['export'] ?? '') === 'csv' && !$error) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="report-' . $kind . '.csv"');
    $out = fopen('php://output', 'wb');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $data['columns'], ';', '"', '');

    foreach ($data['rows'] as $r) {
        fputcsv($out, array_map('safe_csv_cell', $r), ';', '"', '');
    }

    fclose($out);
    exit;
}

$groups = db_select('SELECT ID_group,group_name FROM `GROUP` ORDER BY group_name')->fetchAll();

$title = 'Звіти та аналітика';

$notices = take_flash();
