# Unit Test the Ledger App with PHPUnit: Step by Step

Your website works. Now you prove it with tests. Same format as before: **what to build**, **hints**, **tests to write**, **done when**. You write the code yourself.

Target: PHPUnit 11.5 and PHP 8.3, **running in Docker**. Type every command on Windows, in the project folder. Start the containers first with `docker compose up -d`; [README.md](README.md) explains the commands. Covers the transaction history too (`Entry`, `history()`).

---

## The loop for every test

1. Say one behaviour in a sentence: "a deposit adds to the balance".
2. Write the test: **arrange** the objects, **act**, **assert** the result.
3. Run it.
4. **Break the code on purpose**, watch the test fail, then undo. Your code already exists, so a test you have never seen fail proves little.
5. Commit.

## Where the tests live

```
tests/
├─ Unit/          MoneyTest, AccountTest, TransferServiceTest, LedgerServiceTest
├─ Integration/   OracleAccountRepositoryTest
└─ Support/       InMemoryAccountRepository
phpunit.xml
```

## Contents

0. [Set up PHPUnit](#step-0-set-up-phpunit)
1. [Money basics](#step-1-money-basics)
2. [Format and parse with data providers](#step-2-format-and-parse-with-data-providers)
3. [Account](#step-3-account)
4. [TransferService](#step-4-transferservice)
5. [LedgerService with fakes, stubs and mocks](#step-5-ledgerservice-with-fakes-stubs-and-mocks)
6. [Oracle integration tests](#step-6-oracle-integration-tests)
7. [Test first: totals per currency](#step-7-test-first-totals-per-currency)

Also: [Cheat sheet](#cheat-sheet) and [Troubleshooting](#troubleshooting).

**Your code has two real bugs** that these tests catch: a huge amount (Step 2) and a long owner name (Step 3). A third one, damaged non-English names, is already fixed, and Step 6 adds the test that keeps it fixed.

---

## Step 0: Set up PHPUnit

**Build:** install PHPUnit, tell Composer where the tests are, add `phpunit.xml`, and run one dummy test.

**Hints**

- Install it:

  ```powershell
  docker compose exec web composer require --dev phpunit/phpunit:~11.5
  ```

  `~11.5` means "11.5 or a newer 11.x".
- Add this to `composer.json`, next to `autoload`:

  ```json
  "autoload-dev": {
      "psr-4": { "App\\Tests\\": "tests/" }
  }
  ```

  ```powershell
  docker compose exec web composer dump-autoload
  ```

- Create the folders (on Windows, the container sees them at once):

  ```powershell
  New-Item -ItemType Directory -Force tests\Unit, tests\Integration, tests\Support | Out-Null
  ```

- Create `phpunit.xml` in the project root:

  ```xml
  <?xml version="1.0" encoding="UTF-8"?>
  <phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
           xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
           bootstrap="vendor/autoload.php"
           cacheDirectory=".phpunit.cache"
           colors="true"
           defaultTestSuite="Unit">
      <testsuites>
          <testsuite name="Unit">
              <directory>tests/Unit</directory>
          </testsuite>
          <testsuite name="Integration">
              <directory>tests/Integration</directory>
          </testsuite>
      </testsuites>
      <source>
          <include>
              <directory>src</directory>
          </include>
      </source>
  </phpunit>
  ```

  `defaultTestSuite="Unit"` means a plain `composer test` runs only the fast tests. The Oracle tests run only when you ask (Step 6). The `test` shortcuts are already in the `scripts` section of your `composer.json`.
- Add `/.phpunit.cache/` to `.gitignore`.
- Create `tests/Unit/SanityTest.php`:

  ```php
  <?php
  declare(strict_types=1);

  namespace App\Tests\Unit;

  use PHPUnit\Framework\TestCase;

  final class SanityTest extends TestCase
  {
      public function testPhpUnitRuns(): void
      {
          $this->assertTrue(true);
      }
  }
  ```

**Done when** this prints `OK (1 test, 1 assertion)`. Delete `SanityTest.php` once Step 1 has real tests.

```powershell
docker compose exec web composer test
```

---

## Step 1: Money basics

**Build** `tests/Unit/MoneyTest.php`.

**Hints**

- The file name ends in `Test.php`, the class name matches the file, and every test method starts with `test`.
- One behaviour per method. The method name says what it is.
- Use `assertSame` rather than `assertEquals`: it checks the type as well as the value.
- For an exception, call `expectException` **before** the line that throws.

  ```php
  <?php
  declare(strict_types=1);

  namespace App\Tests\Unit;

  use App\CurrencyMismatchException;
  use App\Money;
  use PHPUnit\Framework\TestCase;

  final class MoneyTest extends TestCase
  {
      public function testOfStoresCentsAndUppercasesTheCurrency(): void
      {
          $money = Money::of(1234, 'usd');

          $this->assertSame(1234, $money->amount);
          $this->assertSame('USD', $money->currency);
      }

      public function testAddingDifferentCurrenciesThrows(): void
      {
          $this->expectException(CurrencyMismatchException::class);

          Money::of(100, 'USD')->add(Money::of(100, 'EUR'));
      }
  }
  ```

**Tests to write**

- `add` returns the sum, and the original Money is unchanged.
- `subtract` works, including a negative result.
- `subtract` and `greaterThan` also throw on different currencies.
- `isPositive`, `isNegative`, `isZero` for 1, -1 and 0.
- `equals`: same value, different amount, different currency.
- `greaterThan`: bigger is true, **equal is false**.

**Done when** all are green, and changing `+` to `-` inside `Money::add` turns a test red.

---

## Step 2: Format and parse with data providers

**Build** more tests in `MoneyTest`: one method, many rows of input.

**Hints**

- A provider is a `public static` method that returns rows. Name the rows, so a failure tells you which one broke.

  ```php
  // at the top of the file
  use PHPUnit\Framework\Attributes\DataProvider;

  // inside the class
  public static function formatCases(): array
  {
      return [
          'whole and cents' => [1234, 'USD 12.34'],
          'negative cents'  => [-5, 'USD -0.05'],
      ];
  }

  #[DataProvider('formatCases')]
  public function testFormat(int $cents, string $expected): void
  {
      $this->assertSame($expected, Money::of($cents, 'USD')->format());
  }
  ```

- Run only these, with readable names:

  ```powershell
  docker compose exec web php vendor/bin/phpunit --testdox --filter testFormat
  ```

**Tests to write**

| Test | Rows |
|---|---|
| `format` | `1234`, `5`, `-5`, `0`, `100` |
| `parse` accepts | `"12.34"`, `"12"`, `"12.5"`, `"0.05"`, `" 7.00 "`, `"-0.05"` |
| `parse` throws `InvalidArgumentException` | `""`, `"abc"`, `"12.345"`, `"1,000"`, `"1e3"`, `".5"`, `"12."` |

**Bug 1: write the test first, then fix**

- `Money::parse('99999999999999999999', 'USD')` should throw `InvalidArgumentException`.
- Run it: **red**. It throws `TypeError`, because the number overflows into a float.
- Fix: limit how many digits the regex accepts (`\d{1,12}` is plenty).
- Add the boundary: `'999999999999.99'` is accepted (99999999999999 cents), `'1000000000000'` is rejected.

**Done when** every row is green, including the two boundary rows.

---

## Step 3: Account

**Build** `tests/Unit/AccountTest.php`.

**Hints**

- `setUp()` runs before **every** test, so each one gets a fresh account.
- `expectException` ends the test at the line that throws. To check that the balance did **not** change, use `try`/`catch` and assert afterwards.

  ```php
  private Account $account;

  protected function setUp(): void
  {
      $this->account = new Account('acc-1', 'Alice', 'USD');
  }

  public function testWithdrawingTooMuchChangesNothing(): void
  {
      $this->account->deposit(Money::of(1000, 'USD'));

      try {
          $this->account->withdraw(Money::of(1001, 'USD'));
          $this->fail('Expected InsufficientFundsException');
      } catch (InsufficientFundsException) {
      }

      $this->assertSame(1000, $this->account->balance()->amount);
  }
  ```

**Tests to write**

- A new account has a zero balance.
- Two deposits add up.
- Withdrawing the exact balance leaves zero.
- Depositing or withdrawing `0` or `-1` throws `InvalidArgumentException` (use a provider).
- Depositing EUR into a USD account throws `CurrencyMismatchException`.
- A blank owner (`''` and `'   '`) throws.
- The owner is trimmed and the currency is uppercased.
- A starting balance in the wrong currency throws, and so does a negative one.
- Each deposit and withdrawal adds one `Entry` to `newEntries()`, with the kind, amount, balance after and note.
- A refused withdrawal adds no entry.
- `clearNewEntries()` empties the list.

**Bug 2: write the test first, then fix**

- The database column holds 100. `Account` accepts any length, so a longer name ends in a server error.
- Test: an owner of 100 characters is accepted, 101 throws `InvalidArgumentException`. Red.
- Fix: a guard in the constructor. Use `strlen()`: it counts bytes, and so does the column.

**Done when** all are green, and deleting the "insufficient funds" check in `withdraw` turns a test red.

---

## Step 4: TransferService

**Build** `tests/Unit/TransferServiceTest.php`.

**Hints**

- In `setUp()`: Alice with 100.00 USD, Bob with 0, and a `new TransferService()`.
- After **every** refused transfer, assert **both** balances.
- One provider can cover several refusals: amount, currency and the expected exception. Catch with `catch (\InvalidArgumentException | \DomainException $e)`, then `$this->assertInstanceOf($expected, $e)`.

**Tests to write**

- 40.00 moves: Alice 60.00, Bob 40.00.
- The total before and after is the same.
- Transferring the exact balance leaves zero.
- Refused, both balances unchanged: too much, zero, negative, an amount in EUR.
- **Refused, both unchanged: a USD amount sent to a EUR account.**
- Same account is refused, even as **two different objects** with the same id.
- Each side records a note naming the other: `Transfer to Bob`, `Transfer from Alice`.
- A refused transfer adds no entry to either account.

**Done when** all are green. Then delete the currency check in `TransferService` and run again. The EUR-account test fails with `9900 is identical to 10000`: an exception was still thrown, but the money had already left Alice. That is why you assert balances, not only the exception.

---

## Step 5: LedgerService with fakes, stubs and mocks

The logic in your `routes.php` closures cannot be tested without a browser. Move it into a class that receives the repository.

**Build** `src/LedgerService.php`, `tests/Support/InMemoryAccountRepository.php` and `tests/Unit/LedgerServiceTest.php`. Write each test before you move the code it covers.

**Hints: the class**

```php
<?php
declare(strict_types=1);

namespace App;

class LedgerService
{
    public function __construct(
        private AccountRepository $repo,
        private TransferService $transfers,
    ) {
    }

    /** @return array{Money, Account} */
    public function deposit(string $id, string $amountText): array
    {
        $account = $this->repo->find($id);
        $amount = Money::parse($amountText, $account->currency());
        $account->deposit($amount);
        $this->repo->save($account);

        return [$amount, $account];
    }

    // withdraw(string $id, string $amountText): array                      same shape
    // transfer(string $fromId, string $toId, string $amountText): array     [$amount, $from, $to]
}
```

Then the route only reads input and shows the result:

```php
[$amount, $account] = $ledger->deposit($id, input('amount'));
```

Create `$ledger = new LedgerService($repo, $transfers);` in `public/index.php`, before it loads `routes.php`, and use `$ledger` in the three POST routes.

**Hints: three kinds of test double**

| Double | What it is | Use it to |
|---|---|---|
| Fake | a small working version that keeps accounts in an array | check what ended up saved |
| Stub | returns fixed answers (`createStub`) | feed the code some input |
| Mock | also checks how it was called (`createMock`) | check `save` was, or was not, called |

- The fake implements `AccountRepository`. It **must `clone`** in both `save` and `find`:

  ```php
  public function find(string $id): Account
  {
      if (!isset($this->accounts[$id])) {
          throw new AccountNotFoundException('Account not found');
      }

      return clone $this->accounts[$id];   // a copy, like a row loaded from a database
  }
  ```

  Without `clone`, you can delete `save()` from `deposit()` and the test still passes.
- The fake also has to treat history as the real one does: keep the new entries, clear them, and return them newest first. Use a second array, `$history`:

  ```php
  public function save(Account ...$accounts): void
  {
      foreach ($accounts as $account) {
          foreach ($account->newEntries() as $entry) {
              $this->history[$account->id()][] = $entry;
          }
          $account->clearNewEntries();
          $this->accounts[$account->id()] = clone $account;
      }
  }

  public function history(string $accountId): array
  {
      $this->find($accountId);   // an unknown id throws, like the real one

      return array_reverse($this->history[$accountId] ?? []);
  }
  ```

- A mock that must never be saved to:

  ```php
  public function testRefusedWithdrawalIsNeverSaved(): void
  {
      $repo = $this->createMock(AccountRepository::class);
      $repo->method('find')->willReturn(new Account('a', 'Alice', 'USD'));
      $repo->expects($this->never())->method('save');

      $this->expectException(InsufficientFundsException::class);

      (new LedgerService($repo, new TransferService()))->withdraw('a', '1');
  }
  ```

- For two accounts: `->method('find')->willReturnMap([['a', $alice], ['b', $bob]])`.
- To check the arguments: `$repo->expects($this->once())->method('save')->with($alice, $bob);`

**Tests to write**

- Fake: deposit, withdraw and transfer each leave the right balances saved.
- Fake: an unknown id throws `AccountNotFoundException`.
- Fake: after a deposit and a withdrawal, `history` has exactly two entries, newest first.
- Mock: a refused withdrawal is never saved.
- Mock: a bad amount (`'abc'`, `'0'`, `'-5'`) is never saved.
- Mock: a refused transfer is never saved.
- Mock: a good transfer calls `save` **once**, with both accounts. One call is one database transaction.

**Done when**

- Deleting `$this->repo->save(...)` from `deposit` turns a test red.
- Moving `save` above `withdraw` turns the "never saved" test red.
- Your website checklist (Step 12 of the website guide) still passes by hand, because you changed the routes.

---

## Step 6: Oracle integration tests

A fake cannot tell you whether your SQL works. These tests use the real database.

**Build** `tests/Integration/OracleAccountRepositoryTest.php`.

**Hints**

- The database has to be running:

  ```powershell
  docker compose up -d
  ```

  ```powershell
  docker compose exec web php vendor/bin/phpunit --testsuite Integration --testdox
  ```

- Skip cleanly when there is no database, and delete only the rows you created:

  ```php
  private \PDO $pdo;
  private OracleAccountRepository $repo;
  private array $ids = [];

  protected function setUp(): void
  {
      if (!getenv('DB_DSN')) {
          $this->markTestSkipped('Needs Oracle: run inside Docker');
      }
      $this->pdo = new \PDO(getenv('DB_DSN'), getenv('DB_USER'), getenv('DB_PASSWORD'), [
          \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
      ]);
      $this->repo = new OracleAccountRepository($this->pdo);
  }

  protected function tearDown(): void
  {
      foreach ($this->ids as $id) {
          // history rows first, because they point at the account
          $this->pdo->prepare('DELETE FROM transactions WHERE account_id = :id')->execute(['id' => $id]);
          $this->pdo->prepare('DELETE FROM accounts WHERE id = :id')->execute(['id' => $id]);
      }
  }

  private function newId(): string
  {
      return $this->ids[] = 't-' . bin2hex(random_bytes(6));   // 14 characters, the column holds 16
  }
  ```

- Do not wrap a test in a transaction to roll it back: `save()` starts its own, and PDO does not allow two.
- These use your development database, so never assert how many rows `all()` returns. Use `assertContains` for your own id.

**Tests to write**

- `save` then `find` gives back the same owner, currency and balance.
- Saving the same account again updates it.
- `all()` includes a saved account.
- `find` on an unknown id throws `AccountNotFoundException`.
- History comes back newest first, with amount, balance after and note. Saving the same object twice does not repeat lines.
- **All or nothing:** save an account. Then deposit into it and save it together with a second one that has a 20-character id. Expect `\PDOException`, then check the first one's balance is still 0 **and** its history is empty.

**Bug 3 is already fixed: keep it fixed**

- Non-English names used to be saved as damaged characters, because the database connection had no character set. `DB_DSN` in `docker-compose.yml` now ends in `;charset=AL32UTF8`. Write this test so nobody loses it:

  ```php
  public function testNonEnglishOwnerNameSurvivesARoundTrip(): void
  {
      $id = $this->newId();
      $this->repo->save(new Account($id, 'José আলী', 'USD'));

      $this->assertSame('José আলী', $this->repo->find($id)->owner());
  }
  ```

- It passes. To see it fail once, remove `;charset=AL32UTF8`, recreate the container and run the tests again. The name comes back as question marks.

  ```powershell
  docker compose up -d
  ```

- Then put the charset back and run `docker compose up -d` again.

**Done when** all integration tests are green, and `docker compose exec web composer test` still runs only the unit tests.

---

## Step 7: Test first: totals per currency

A new feature, this time with the test before the code.

**Build** `LedgerService::totalsByCurrency(): array`, returning currency code => `Money`, then show the totals under the accounts table.

**Hints**

- Add **one** test, see it fail, write just enough code to pass, repeat.
- Group by currency first: `add()` throws on mixed currencies, on purpose.
- Compare arrays of Money with `assertEquals`. It compares objects by value; `assertSame` would demand the very same objects.
- `ksort()` gives the page a stable order.

**Tests to write, in this order**

1. No accounts gives `[]`.
2. One account gives its balance.
3. Two USD accounts are added together.
4. USD and EUR stay separate.

**Done when** the four tests are green and the accounts page shows a total for each currency.

---

## Cheat sheet

| Need | Use |
|---|---|
| Same value and type | `assertSame` |
| Same content, different objects | `assertEquals` |
| Exception | `expectException(X::class)` before the call |
| Check state after an exception | `try` / `catch`, with `$this->fail()` inside the `try` |
| Fresh objects for each test | `setUp()` |
| Table of cases | `#[DataProvider('cases')]` + `public static function cases(): array` |
| Unit tests | `docker compose exec web composer test` |
| Run one test | `docker compose exec web php vendor/bin/phpunit --filter testMethodName` |
| Readable output | `docker compose exec web php vendor/bin/phpunit --testdox` |

A coverage report (`--coverage-text`) needs the Xdebug or PCOV extension, which your Docker image does not have. You can skip it while learning.

## Troubleshooting

| Symptom | Likely cause and fix |
|---|---|
| "No tests executed!" | File must end in `Test.php`, methods must start with `test`, folder is `tests/Unit` |
| `Class "App\Tests\..." not found` | Check `autoload-dev`, run `docker compose exec web composer dump-autoload`, and match the namespace to the folder |
| Data provider error | The provider must be `public static` |
| Test marked "risky: did not perform any assertions" | A `try`/`catch` test with no assert after it |
| Passes alone, fails with the others | Tests share state. Build fresh objects in `setUp()` |
| All Oracle tests "skipped" | You ran them on Windows. Use `docker compose exec web ...` |
| `composer: executable file not found` | The image is old: `docker compose up -d --build` |
| `service "web" is not running` | `docker compose up -d` |

If you get stuck, paste your test and the output here and ask for a hint.
