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
