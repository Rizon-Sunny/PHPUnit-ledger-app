<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Ledger') ?></title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <nav class="nav">
        <div class="container">
            <a class="brand" href="/accounts">Ledger</a>
            <a href="/accounts">Accounts</a>
            <a href="/accounts/new">New account</a>
            <a href="/transfer">Transfer</a>
        </div>
    </nav>

    <main class="container">
        <?php foreach (pull_flash() as $message): ?>
            <div class="flash flash-<?= e($message['type']) ?>"><?= e($message['message']) ?></div>
        <?php endforeach; ?>

        <?= $content ?>
    </main>
</body>
</html>
