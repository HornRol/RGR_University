<?php

require_once __DIR__ . '/../../../../src/helper_log.php';

$title = 'Універ — облік навчального процесу';

$statistics = [];

if ($isAdmin) {
    $tables = [
        'STUDENT' => 'Студенти',
        'TEACHER' => 'Викладачі',
        'SCHEDULE' => 'Заняття',
        'GRADES' => 'Оцінки'
    ];

    foreach ($tables as $table => $label) {
        $statistics[$label] = (int)db_select("SELECT COUNT(*) FROM " . $table)->fetchColumn();
    }
}

$notices = take_flash();
