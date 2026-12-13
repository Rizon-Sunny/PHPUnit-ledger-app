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

$router->get('/account', function () use ($repo) {
    $id = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';

    try {
        $account = $repo->find($id);
    } catch (DomainException $e) {
        http_response_code(404);
        render('404', ['title' => 'Not found']);
        return;
    }

    render('accounts/show', ['account' => $account, 'history' => $repo->history($id), 'title' => $account->owner()]);
});

$router->post('/deposit', function () use ($repo) {
    $id = input('id');
    try {
        $account = $repo->find($id);
        $amount = Money::parse(input('amount'), $account->currency());
        $account->deposit($amount);
        $repo->save($account);
        flash('success', 'Deposited ' . $amount->format() . '. New balance: ' . $account->balance()->format());
    } catch (InvalidArgumentException | DomainException $e) {
        flash('error', $e->getMessage());
    }
    redirect('/account?id=' . urlencode($id));
});

$router->post('/withdraw', function () use ($repo) {
    $id = input('id');
    try {
        $account = $repo->find($id);
        $amount = Money::parse(input('amount'), $account->currency());
        $account->withdraw($amount);
        $repo->save($account);
        flash('success', 'Withdrew ' . $amount->format() . '. New balance: ' . $account->balance()->format());
    } catch (InvalidArgumentException | DomainException $e) {
        flash('error', $e->getMessage());
    }
    redirect('/account?id=' . urlencode($id));
});

$router->get('/transfer', function () use ($repo) {
    render('transfer', ['accounts' => $repo->all(), 'title' => 'Transfer']);
});

$router->post('/transfer', function () use ($repo, $transfers) {
    try {
        $from = $repo->find(input('from'));
        $to = $repo->find(input('to'));
        $amount = Money::parse(input('amount'), $from->currency());

        $transfers->transfer($from, $to, $amount);
        $repo->save($from, $to);

        flash('success', 'Moved ' . $amount->format() . ' from ' . $from->owner() . ' to ' . $to->owner());
    } catch (InvalidArgumentException | DomainException $e) {
        flash('error', $e->getMessage());
        redirect('/transfer');
    }

    redirect('/accounts');
});
