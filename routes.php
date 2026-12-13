<?php
declare(strict_types=1);

// $router comes from public/index.php (require shares variables).

$router->get('/', function () {
    header('Location: /accounts');   // inline for now; moves to helpers.php in Step 3
    exit;
});

$router->get('/accounts', function () {
    echo '<h1>Accounts</h1><p>Placeholder.</p>';
});
