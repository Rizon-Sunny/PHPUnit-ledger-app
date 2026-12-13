<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?= e($title ?? 'Ledger') ?></title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <nav>
        <div class="container">
            <a href="/accounts">Accounts</a>
            <a href="/accounts/new">New account</a>
            <a href="/transfer">Transfer</a>
        </div>
    </nav>

    <div class="container">
        <?php foreach (pull_flash() as $message): ?>
            <div class="flash flash-<?= e($message['type']) ?>"><?= e($message['message']) ?></div>
        <?php endforeach; ?>

        <?= $content ?>
    </div>
</body>
</html>
