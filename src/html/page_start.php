<!DOCTYPE html>
<html lang="uk">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= h($title) ?> — Універ</title>
        <link rel="stylesheet" href="/shared/css/style.css">
        <link rel="stylesheet" href="/shared/css/rgr.css">
        <link rel="stylesheet" href="<?= h($pageCss) ?>">
    </head>
    <body class="rgr <?= $user ? '' : 'guest' ?>">
        <?php if ($user): ?>
            <?php require __DIR__ . '/header.php'; ?>
        <?php endif; ?>
        <main>
            <h1><?= h($title) ?></h1>
            <?php foreach ($notices as $msg): ?>
                <p class="notice <?= $msg['type'] === 'success' ? 'success' : 'error' ?>"><?= h($msg['text']) ?></p>
            <?php endforeach; ?>
