<?php
declare(strict_types=1);

// $router, $repo and $transfers come from public/index.php (require shares variables).

use App\Account;
use App\Money;

$currencies = ['USD', 'EUR', 'GBP'];

$router->get('/', function () {
    redirect('/accounts');
});

$router->get('/accounts', function () use ($repo) {
    render('accounts/index', ['accounts' => $repo->all(), 'title' => 'Accounts']);
});

$router->get('/accounts/new', function () use ($currencies) {
    render('accounts/new', ['currencies' => $currencies, 'title' => 'New account']);
});

$router->post('/accounts', function () use ($repo, $currencies) {
    try {
        $currency = input('currency');
        if (!in_array($currency, $currencies, true)) {
            throw new InvalidArgumentException('Choose a currency');
        }

        $account = new Account(bin2hex(random_bytes(4)), input('owner'), $currency);
        $repo->save($account);
        flash('success', 'Account created for ' . $account->owner());
    } catch (InvalidArgumentException | DomainException $e) {
        flash('error', $e->getMessage());
        redirect('/accounts/new');
    }

    redirect('/accounts');
});
