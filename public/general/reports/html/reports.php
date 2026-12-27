<?php

require __DIR__ . '/../log/log_reports.php';
require_once __DIR__ . '/../../../../src/html/helper_html.php';

$pageCss = '/general/reports/css/style.css';
require __DIR__ . '/../../../../src/html/page_start.php';
?>
<form method="get" class="fields">
    <label>Звіт
        <select name="kind">
            <?php foreach ($kinds as $key => $label): ?>
                <option value="<?= h($key) ?>" <?= $kind === $key ? 'selected' : '' ?>><?= h($label) ?></option>
            <?php endforeach; ?>
        </select>
    </label>

    <label>Група
        <select name="group">
            <option value="0">Усі групи</option>
            <?php foreach ($groups as $g): ?>
                <option
                    value="<?= (int)$g['ID_group'] ?>" <?= is_scalar($filters['group']) && (string)$filters['group'] === (string)$g['ID_group'] ? 'selected' : '' ?>><?= h($g['group_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>

    <label>Від
        <input type="date" name="from" value="<?= h(is_string($filters['from'])?$filters['from']:'') ?>">
    </label>

    <label>До
        <input type="date" name="to" value="<?= h(is_string($filters['to'])?$filters['to']:'') ?>">
    </label>

    <label>Мін. годин (для дисциплін)
        <input
            type="number"
            name="hours"
            min="0"
            max="10000"
            value="<?= h(is_scalar($filters['hours'])?(string)$filters['hours']:'75') ?>">
    </label>
    <button>Сформувати</button>
    <button name="export" value="csv">CSV</button>
</form>
<?php if ($error): ?>
    <p class="notice error"><?= h($error) ?></p>
<?php else: ?>
    <h2><?= h($kinds[$kind]) ?></h2>
    <p class="muted"><?= $kind === 'subjects' ? 'У цьому звіті застосовується мінімальний обсяг годин; дати та група не враховуються.' : 'Період визначається датою заняття; враховуються лише наявні оцінки або відмітки.' ?> Рядків: <?= count($data['rows']) ?>.</p>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <?php foreach ($data['columns'] as $c): ?>
                        <th><?= h($c) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($data['rows'] as $r): ?>
                    <tr>
                        <?php foreach ($r as $v): ?>
                            <td><?= h((string)$v) ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$data['rows']): ?>
        <p>Немає даних за обраними параметрами.</p>
    <?php endif; ?>
<?php endif; ?>

</main>
</body>
</html>
