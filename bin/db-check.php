<?php
declare(strict_types=1);

$pdo = new PDO(getenv('DB_DSN'), getenv('DB_USER'), getenv('DB_PASSWORD'), [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

echo 'Connected. Accounts in table: ',
    $pdo->query('SELECT COUNT(*) FROM accounts')->fetchColumn(), PHP_EOL;
