<?php
declare(strict_types=1);
require __DIR__ . '/../vendor/autoload.php';

use App\Money;

function check(string $label, $actual, $expected): void
{
    echo ($actual === $expected ? 'ok   ' : 'FAIL ') . $label . ' => ' . var_export($actual, true) . PHP_EOL;
}

// format
check('format 1234', Money::of(1234, 'usd')->format(), 'USD 12.34');
check('format -5', Money::of(-5, 'usd')->format(), 'USD -0.05');
check('format 0', Money::of(0, 'usd')->format(), 'USD 0.00');

// parse
foreach ([['12.34', 1234], ['12', 1200], ['12.5', 1250], ['0.05', 5], [' 7.00 ', 700], ['-0.05', -5]] as [$text, $cents]) {
    check("parse '$text'", Money::parse($text, 'USD')->amount, $cents);
}
foreach (['', 'abc', '12.345', '1,000', '1e3', '.5', '12.'] as $text) {
    try {
        Money::parse($text, 'USD');
        check("parse '$text' throws", 'no error', 'error');
    } catch (InvalidArgumentException $e) {
        check("parse '$text' throws", 'error', 'error');
    }
}

// add, subtract, compare
$a = Money::of(1000, 'USD');
$b = Money::of(250, 'USD');
check('add', $a->add($b)->amount, 1250);
check('subtract', $a->subtract($b)->amount, 750);
check('original unchanged', $a->amount, 1000);
check('isPositive', $a->isPositive(), true);
check('isNegative', Money::of(-1, 'USD')->isNegative(), true);
check('isZero', Money::of(0, 'USD')->isZero(), true);
check('equals', $a->equals(Money::of(1000, 'usd')), true);
check('equals other currency', $a->equals(Money::of(1000, 'EUR')), false);
check('greaterThan', $a->greaterThan($b), true);

// currency mismatch
foreach (['add', 'subtract', 'greaterThan'] as $method) {
    try {
        $a->$method(Money::of(1, 'EUR'));
        check("$method mismatch throws", 'no error', 'error');
    } catch (App\CurrencyMismatchException $e) {
        check("$method mismatch throws", $e->getMessage(), 'Currencies do not match (USD and EUR)');
    }
}

// ---- Account ----
use App\Account;

function throws(string $label, callable $fn, string $class): void
{
    try {
        $fn();
        check($label, 'no error', $class);
    } catch (Throwable $e) {
        check($label, $e::class, $class);
    }
}

$acc = new Account('acc-1', 'Alice', 'usd');
check('new account is zero', $acc->balance()->format(), 'USD 0.00');
check('currency uppercased', $acc->currency(), 'USD');
$acc->deposit(Money::of(10000, 'USD'));
check('deposit 100.00', $acc->balance()->format(), 'USD 100.00');
$acc->withdraw(Money::of(3000, 'USD'));
check('withdraw 30.00', $acc->balance()->format(), 'USD 70.00');
throws('withdraw 70.01', fn() => $acc->withdraw(Money::of(7001, 'USD')), App\InsufficientFundsException::class);
check('balance still 70.00', $acc->balance()->format(), 'USD 70.00');
$acc->withdraw(Money::of(7000, 'USD'));
check('withdraw exactly 70.00', $acc->balance()->format(), 'USD 0.00');

throws('deposit 0', fn() => $acc->deposit(Money::of(0, 'USD')), InvalidArgumentException::class);
throws('deposit -5', fn() => $acc->deposit(Money::of(-5, 'USD')), InvalidArgumentException::class);
throws('withdraw 0', fn() => $acc->withdraw(Money::of(0, 'USD')), InvalidArgumentException::class);
throws('deposit EUR into USD', fn() => $acc->deposit(Money::of(100, 'EUR')), App\CurrencyMismatchException::class);
throws('blank owner', fn() => new Account('x', '   ', 'USD'), InvalidArgumentException::class);
throws('negative start balance', fn() => new Account('x', 'Bob', 'USD', Money::of(-1, 'USD')), InvalidArgumentException::class);
throws('start balance wrong currency', fn() => new Account('x', 'Bob', 'USD', Money::of(1, 'EUR')), App\CurrencyMismatchException::class);
$loaded = new Account('acc-2', 'Bob', 'EUR', Money::of(500, 'EUR'));
check('load with balance', $loaded->balance()->format(), 'EUR 5.00');

// ---- TransferService ----
use App\TransferService;

$service = new TransferService();
$alice = new Account('a', 'Alice', 'USD', Money::of(10000, 'USD'));
$bob = new Account('b', 'Bob', 'USD');
$service->transfer($alice, $bob, Money::of(4000, 'USD'));
check('transfer: from', $alice->balance()->format(), 'USD 60.00');
check('transfer: to', $bob->balance()->format(), 'USD 40.00');

$carol = new Account('c', 'Carol', 'EUR');
$alice2 = new Account('a', 'Alice again', 'USD', Money::of(6000, 'USD'));   // same id as Alice
$failing = [
    'too much money' => [$alice, $bob, Money::of(999999, 'USD'), App\InsufficientFundsException::class],
    'USD to EUR account' => [$alice, $carol, Money::of(100, 'USD'), App\CurrencyMismatchException::class],
    'same account (two objects)' => [$alice, $alice2, Money::of(100, 'USD'), InvalidArgumentException::class],
    'zero amount' => [$alice, $bob, Money::of(0, 'USD'), InvalidArgumentException::class],
];
foreach ($failing as $label => [$from, $to, $amount, $class]) {
    throws("transfer fails: $label", fn() => $service->transfer($from, $to, $amount), $class);
    check('  nothing moved', $alice->balance()->amount + $bob->balance()->amount + $carol->balance()->amount, 10000);
    check('  alice still 60.00', $alice->balance()->format(), 'USD 60.00');
}

// ---- OracleAccountRepository (uses the real database) ----
use App\AccountNotFoundException;
use App\OracleAccountRepository;

$pdo = new PDO(getenv('DB_DSN'), getenv('DB_USER'), getenv('DB_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("DELETE FROM transactions WHERE account_id LIKE 'scratch-%'");
$pdo->exec("DELETE FROM accounts WHERE id LIKE 'scratch-%'");

$repo = new OracleAccountRepository($pdo);
$one = new Account('scratch-1', 'Alice', 'USD', Money::of(10000, 'USD'));
$two = new Account('scratch-2', 'Bob', 'EUR');
$repo->save($one, $two);

$again = (new OracleAccountRepository($pdo))->find('scratch-1');   // a NEW repository object
check('repo: balance survives', $again->balance()->format(), 'USD 100.00');
check('repo: owner survives', $again->owner(), 'Alice');
check('repo: currency survives', $repo->find('scratch-2')->currency(), 'EUR');

$one->withdraw(Money::of(2500, 'USD'));
$repo->save($one);
check('repo: update works', $repo->find('scratch-1')->balance()->format(), 'USD 75.00');
check('repo: all() contains both', count(array_filter($repo->all(), fn($a) => str_starts_with($a->id(), 'scratch-'))), 2);
throws('repo: find unknown id', fn() => $repo->find('nope'), AccountNotFoundException::class);

$history = $repo->history('scratch-1');
check('history: one line saved', count($history), 1);
check('history: kind', $history[0]->kind, 'withdraw');
check('history: balance after', $history[0]->balanceAfter->format(), 'USD 75.00');
$repo->save($one);
check('history: saving again adds nothing', count($repo->history('scratch-1')), 1);

$pdo->exec("DELETE FROM transactions WHERE account_id LIKE 'scratch-%'");
$pdo->exec("DELETE FROM accounts WHERE id LIKE 'scratch-%'");
