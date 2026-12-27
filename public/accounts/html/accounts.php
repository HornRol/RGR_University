<?php

require __DIR__ . '/../log/log_accounts.php';
require_once __DIR__ . '/../../../src/html/helper_html.php';

$pageCss = '/accounts/css/style.css';
require __DIR__ . '/../../../src/html/page_start.php';
?>
<p>Підтверджуйте нові реєстрації після перевірки особи. Роль має відповідати одному запису навчального профілю.</p>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Логін</th>
                <th>Поточна роль</th>
                <th>Призначення</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($accounts as $a): ?>
                <tr>
                    <td><?= h($a['login']) ?></td>
                    <td><?= h(role_label($a['role'])) ?></td>
                    <td>
                        <?php if ($a['role'] !== 'admin'): ?>
                            <form method="post" class="mini">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$a['ID_user'] ?>">
                                <button name="role" value="pending">Призупинити</button>
                            </form>

                            <form method="post" class="mini">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$a['ID_user'] ?>">
                                <select name="person" required aria-label="Викладач">
                                    <option value="">Виберіть викладача</option>
                                    <?php foreach ($teachers as $t): ?>
                                        <option
                                            value="<?= (int)$t['id'] ?>" <?= $a['ID_teacher'] === $t['id'] ? 'selected' : '' ?>><?= h($t['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button name="role" value="teacher">Викладач</button>
                            </form>

                            <form method="post" class="mini">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$a['ID_user'] ?>">
                                <select name="person" required aria-label="Студент">
                                    <option value="">Виберіть студента</option>
                                    <?php foreach ($students as $s): ?>
                                        <option
                                            value="<?= (int)$s['id'] ?>" <?= $a['ID_student'] === $s['id'] ? 'selected' : '' ?>><?= h($s['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button name="role" value="student">Студент</button>
                            </form>
                        <?php else: ?>
                            Початковий адміністратор
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

</main>
</body>
</html>
