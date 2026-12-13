<?php
declare(strict_types=1);

// $router comes from public/index.php (require shares variables).

$router->get('/', function () {
    redirect('/accounts');
});

$router->get('/accounts', function () {
    render('accounts/index', ['accounts' => [], 'title' => 'Accounts']);
});
