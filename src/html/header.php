<header>
    <strong>Університет</strong>
    <nav aria-label="Навігація">
        <a href="/">Головна</a>
        <?php if ($isAdmin): ?>
            <a href="/student/table/html/student.php?type=start">Студенти</a>
            <a href="/grades/table/html/grades.php?type=start">Оцінки</a>
            <a href="/schedule/table/html/schedule.php?type=start">Розклад</a>
            <a href="/subject/table/html/subject.php?type=start">Предмети</a>
            <a href="/group/table/html/group.php?type=start">Групи</a>
            <a href="/specialty_department/table/html/specialty_department.php?type=start">Спеціальності за департаментами</a>
            <a href="/specialty/table/html/specialty.php?type=start">Спеціальності</a>
            <a href="/lecturer/table/html/lecturer.php?type=start">Викладачі</a>
            <a href="/attendance/table/html/attendance.php?type=start">Відвідуваність</a>
            <a href="/department/table/html/department.php?type=start">Департаменти</a>
            <a href="/general/reports/html/reports.php">Звіти</a>
            <a href="/accounts/html/accounts.php">Облікові записи</a>
        <?php elseif ($isTeacher || $isStudent): ?>
            <a href="/schedule/table/html/schedule.php">Розклад</a>
            <a href="/attendance/table/html/attendance.php">Відвідуваність</a>
            <a href="/grades/table/html/grades.php">Оцінки</a>
        <?php endif; ?>
    </nav>

    <div class="user-menu">
        <p><?= h($user['login']) ?> · <?= h(role_label($user['role'])) ?></p>

        <form method="post" action="/login/log/logout.php">
            <?= csrf_field() ?>
            <button>Вийти</button>
        </form>
    </div>
</header>
