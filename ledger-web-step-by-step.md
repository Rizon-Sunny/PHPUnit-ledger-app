# Build the Ledger Website: Step by Step (Before the Unit Tests)

> **This project now runs in Docker.** The commands below were written for PHP installed on Windows. Use these instead (details in [README.md](README.md)):
>
> | Where this guide says | Run |
> |---|---|
> | `php ...` | `docker compose exec web php ...` |
> | `composer ...` | `docker compose exec web composer ...` |
> | `php -S localhost:8000 -t public` | `docker compose up -d` |
> | Step 0 (install PHP with winget) | not needed |
>
> Storage is now Oracle, not the JSON file of Step 7.

This guide builds the **browser version** of the simple ledger plan. It has the same three features, **Money**, **Account** and **Transfer**, but now you use them through web pages.

- No framework: plain PHP 8.2+, Composer, PHP's built-in dev server.
- No database: accounts are saved in one JSON file.
- You write all the code yourself. Each step gives you **what to build**, **hints**, and **done when** criteria.
- Run `git init` once and commit after every step, so you can always go back.
- The unit tests come **after** this guide (see [Next: unit tests](#next-unit-tests)). Nothing here needs PHPUnit.

---

## What you will end up with

| Method | URL | What it does |
|---|---|---|
| GET | `/` | redirects to `/accounts` |
| GET | `/accounts` | table of all accounts with balances |
| GET | `/accounts/new` | form: owner name and currency |
| POST | `/accounts` | creates the account, redirects to its page |
| GET | `/account?id=...` | one account: balance, deposit form, withdraw form |
| POST | `/deposit` | deposits, redirects back to the account page |
| POST | `/withdraw` | withdraws, redirects back to the account page |
| GET | `/transfer` | form: from account, to account, amount |
| POST | `/transfer` | moves the money, redirects to `/accounts` |

## Three rules that keep the code easy to test later

1. **Domain classes** (`App\Money`, `App\Account`, `App\TransferService`, the exceptions) never touch HTML, `$_POST`, `$_SESSION`, `echo` or files. Values in, values out, or an exception.
2. **Web code** (`App\Web\...`, `routes.php`, `templates/`) does all the HTTP work: read the input, call the domain classes, show the result.
3. **Storage hides behind an interface** (`AccountRepository`), so a test can swap in a fake that keeps accounts in memory.

If you keep these three rules, the unit tests will be easy to write.

## Folder layout when you are done

```
Ledger-web/
├─ composer.json
├─ routes.php                      all the routes (URL -> code)
├─ public/
│  ├─ index.php                    front controller: the only file the browser reaches
│  └─ css/style.css
├─ src/                            namespace App\   (domain, no HTML)
│  ├─ Money.php
│  ├─ Account.php
│  ├─ TransferService.php
│  ├─ CurrencyMismatchException.php
│  ├─ InsufficientFundsException.php
│  ├─ AccountNotFoundException.php
│  ├─ AccountRepository.php        interface
│  ├─ JsonAccountRepository.php
│  └─ Web/                         namespace App\Web\   (HTTP only)
│     ├─ Router.php
│     └─ helpers.php               e(), render(), redirect(), flash(), input() ...
├─ templates/
│  ├─ layout.php
│  ├─ accounts/index.php, new.php, show.php
│  ├─ transfer.php
│  └─ 404.php
├─ storage/accounts.json           created by the app, git-ignored
└─ bin/scratch.php                 throwaway checks until you have real tests
```

## Contents

0. [Fix PHP and check your tools](#step-0-fix-php-and-check-your-tools)
1. [Project skeleton and dev server](#step-1-project-skeleton-and-dev-server)
2. [Front controller and router](#step-2-front-controller-and-router)
3. [Layout, helpers and flash messages](#step-3-layout-helpers-and-flash-messages)
4. [Money](#step-4-money)
5. [Account](#step-5-account)
6. [TransferService](#step-6-transferservice)
7. [Saving accounts to a file](#step-7-saving-accounts-to-a-file)
8. [Account list and new account pages](#step-8-account-list-and-new-account-pages)
9. [Account page with deposit and withdraw](#step-9-account-page-with-deposit-and-withdraw)
10. [Transfer page](#step-10-transfer-page)
11. [Safety and polish](#step-11-safety-and-polish)
12. [Acceptance checklist](#step-12-acceptance-checklist)

Also: [Troubleshooting](#troubleshooting) and [Next: unit tests](#next-unit-tests).

**Daily workflow:** keep two terminals open. One runs the dev server (Step 1) and shows PHP errors. The other is for `composer`, `git` and `php bin/scratch.php`.

---

## Step 0: Fix PHP and check your tools

**Build:** nothing yet. Just get a working `php` and `composer`.

**What I found on this PC:** Composer is installed (`C:\composer\composer.bat`), but `php` is not found. The WinGet PHP 8.2 folder is on your PATH, but it only contains `php.ini` files. `php.exe` is gone. Composer needs `php`, so fix this first.

**Hints**

- Install a fresh PHP (8.2 or newer is required):

  ```powershell
  winget install PHP.PHP.8.3
  ```

- **Close and reopen** your terminal (and the terminal tab in Claude) so PATH refreshes.
- If winget says the old PHP 8.2 is "already installed", run `winget uninstall PHP.PHP.8.2` first, then install again.
- The old, empty 8.2 folder on your PATH is harmless once a working PHP is found.

**Done when** both of these print a version (PHP 8.2 or higher) with no error:

```powershell
php -v
```

```powershell
composer -V
```

---

## Step 1: Project skeleton and dev server

**Build:** the folders, `composer.json` with autoloading, and a first page that proves the server works.

**Hints**

- Work inside `C:\WORK\PHP\Ledger-web`. Create the folders:

  ```powershell
  New-Item -ItemType Directory -Force public\css, src\Web, templates\accounts, storage, bin | Out-Null
  ```

- Run `composer init` (skip the "require" questions, you need no packages yet).
- Add PSR-4 autoloading to `composer.json`:

  ```json
  "autoload": {
      "psr-4": { "App\\": "src/" }
  }
  ```

- Run `composer dump-autoload` **every time you edit the autoload section**.
- Create `.gitignore` with two lines: `/vendor/` and `/storage/accounts.json`.
- Put `declare(strict_types=1);` at the top of every PHP file you write (not needed in the `templates/` files).
- Create `public/index.php`: `require __DIR__ . '/../vendor/autoload.php';` then print a heading "Ledger".
- Start the server from the project root. The `-d display_errors=1` part makes PHP errors show up in the browser while you learn:

  ```powershell
  php -d display_errors=1 -S localhost:8000 -t public
  ```

  Stop it with `Ctrl+C`. If port 8000 is busy, use 8080.

**Done when** `http://localhost:8000` shows your "Ledger" heading and the terminal logs the request.

---

## Step 2: Front controller and router

**Build:** a tiny router so every URL goes through `public/index.php`, and `routes.php` where you list the pages.

**Hints**

- A *front controller* is one entry file that handles every request. The browser asks for `/accounts`, the server runs `public/index.php`, and your router picks the right code.
- Create `App\Web\Router` with three methods:
  - `get(string $path, callable $handler)`
  - `post(string $path, callable $handler)`
  - `dispatch(string $method, string $path): void`
- Store handlers in an array keyed by method and path, for example `$this->routes['GET']['/accounts']`.
- Get the path with `parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)` and remove a trailing `/` (but keep `/` itself). Use `$_SERVER['REQUEST_METHOD']` for the method.
- If no route matches, call `http_response_code(404)` and show a "Page not found" message.
- Routes are closures, for example `$router->get('/accounts', function () { ... });`. Closures can use outside objects with `use ($repo)`.
- `public/index.php` should do the setup (autoload, session, create objects), then `require __DIR__ . '/../routes.php';`, then call `dispatch`. Because `require` shares variables, `routes.php` can use `$router` directly.
- Add `redirect(string $to): never` that sends `header('Location: ' . $to);` and then `exit;`. You will use it a lot. Put it in `src/Web/helpers.php` in Step 3 (for now, write it inline).
- If a nested URL like `/accounts/new` gives a 404 from the server itself, give the server the router script explicitly:

  ```powershell
  php -d display_errors=1 -S localhost:8000 -t public public/index.php
  ```

**Done when**

- `/` redirects to `/accounts`.
- `/accounts` prints a placeholder.
- `/nope` shows "Page not found" and the browser dev tools (Network tab) show status **404**.

---

## Step 3: Layout, helpers and flash messages

**Build:** a shared page layout, a few helper functions, a stylesheet, and "flash" messages (a one-time success or error banner shown after a redirect).

**Hints**

- Functions cannot be autoloaded by class name, so register the helper file in `composer.json`:

  ```json
  "autoload": {
      "psr-4": { "App\\": "src/" },
      "files": ["src/Web/helpers.php"]
  }
  ```

  Then run `composer dump-autoload`.
- In `src/Web/helpers.php` write these functions:

  ```php
  function e(string $value): string
  {
      return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
  }

  function render(string $template, array $data = []): void
  {
      extract($data);                 // ['accounts' => [...]] becomes $accounts
      ob_start();
      require __DIR__ . '/../../templates/' . $template . '.php';
      $content = ob_get_clean();      // the page body, as a string
      require __DIR__ . '/../../templates/layout.php';
  }
  ```

  Never build `$template` from user input.
- **Escaping rule:** every `<?= ... ?>` in a template goes through `e()`. The only exception is `<?= $content ?>` in the layout, which is HTML you built yourself.
- Add `redirect()` here too, plus:
  - `input(string $key): string`: returns `$_POST[$key]` only if it is a string, otherwise `''`. This stops a crash if someone posts `amount[]=1`.
  - `flash(string $type, string $message): void`: appends to `$_SESSION['flash']`.
  - `pull_flash(): array`: returns the flash messages and clears them.
- Call `session_start();` in `public/index.php`, before any output.
- `templates/layout.php`: HTML skeleton, a nav bar (Accounts, New account, Transfer), then the flash messages (use `pull_flash()`), then `<?= $content ?>`. Link the stylesheet as `/css/style.css`.
- Put basic styling in `public/css/style.css`: a centred container, a table, buttons, green/red flash banners.
- Make `/accounts` call `render('accounts/index', ['accounts' => []])`, and show "No accounts yet." in the template when the list is empty.

**Done when**

- `/accounts` shows the nav bar and the "No accounts yet." message inside the layout.
- Temporarily call `flash('success', 'It works')` and `flash('error', '<b>boom</b>')` in the route: reloading shows a green and a red banner **once**, and the `<b>` appears as plain text, not bold. Remove the test calls afterwards.

---

## Step 4: Money

**Never use floats for money.** Store amounts as an `int` of cents.

**Build** `App\Money` with two read-only properties: `amount` (int, cents) and `currency` (string, like `"USD"`). Every currency has 2 decimal places.

| Method | Notes |
|---|---|
| `Money::of(int $cents, string $currency)` | named constructor; uppercases the currency |
| `Money::parse(string $text, string $currency)` | **extra for the website**: turns what a user typed (`"12.34"`) into Money |
| `add(Money $other)` | returns a **new** Money; throws if currencies differ |
| `subtract(Money $other)` | same rules as `add` |
| `isPositive()`, `isNegative()`, `isZero()` | |
| `equals(Money $other)` | same amount and same currency |
| `greaterThan(Money $other)` | throws if currencies differ |
| `format()` | `"USD 12.34"`, `"USD -0.05"`, `"USD 0.00"` |

**Hints**

- Use a `private` constructor and `readonly` properties, so a Money can never change after it is made.
- Create `CurrencyMismatchException`. Make it extend `\DomainException`. (Plan for two kinds of error: `InvalidArgumentException` = the input was bad, `DomainException` = a business rule was broken. The web layer will catch both and show the message.)
- Write the error messages so a user can read them, because you will show them on the page. For example: `"Currencies do not match (USD and EUR)"`.
- `format()`: work with `abs($amount)`, split into `intdiv(..., 100)` and `% 100`, pad the cents with `str_pad(..., 2, '0', STR_PAD_LEFT)`, and add the `-` sign yourself. `-5` cents must print as `-0.05`.
- `parse()` is where the website meets Money. Follow these steps, and never use `(float)`:
  1. `trim()` the text.
  2. Check it with a regex like `/^-?\d+(\.\d{1,2})?$/`. If it does not match, throw `InvalidArgumentException("Enter an amount like 12.34")`.
  3. Remember the sign separately, then remove the `-`.
  4. Split on `.`. Whole part × 100 plus the cents part, where `"5"` means 50 cents, so pad the right: `str_pad($frac, 2, '0')`.
  5. Apply the sign at the end. If you do `(int)"-0"` first, `-0.05` loses its sign: the same kind of bug as in `format()`.

  | Input | Result in cents |
  |---|---|
  | `"12.34"` | 1234 |
  | `"12"` | 1200 |
  | `"12.5"` | 1250 |
  | `"0.05"` | 5 |
  | `" 7.00 "` | 700 |
  | `"-0.05"` | -5 |
  | `""`, `"abc"`, `"12.345"`, `"1,000"`, `"1e3"`, `".5"`, `"12."` | throws `InvalidArgumentException` |

- Why not `(int)($text * 100)`? Because floats cannot store most decimals exactly: `(int)(0.57 * 100)` gives 56.

**Quick check without PHPUnit:** write a throwaway `bin/scratch.php`:

```php
<?php
declare(strict_types=1);
require __DIR__ . '/../vendor/autoload.php';

use App\Money;

echo Money::of(1234, 'usd')->format(), PHP_EOL;   // USD 12.34
echo Money::of(-5, 'usd')->format(), PHP_EOL;     // USD -0.05
echo Money::parse('12.5', 'USD')->format(), PHP_EOL; // USD 12.50
```

Run it with `php bin/scratch.php`. Add a line for every row in the tables above.

**Done when** every method and every `parse` row behaves as listed, and there is no `float` anywhere in `Money`.

---

## Step 5: Account

**Build** `App\Account` with an id (string), owner name, currency, and a balance (Money).

| Method | Notes |
|---|---|
| `__construct(string $id, string $owner, string $currency, ?Money $balance = null)` | balance defaults to zero; the optional value is how you **load a saved account** later |
| `id()`, `owner()`, `currency()`, `balance()` | simple getters |
| `deposit(Money $amount)` | adds to the balance |
| `withdraw(Money $amount)` | subtracts; can never go below zero |

**Hints**

- Unlike Money, an Account changes over time, so `deposit` and `withdraw` change the object itself.
- Put guard clauses at the top of the constructor and each method:
  - owner name must not be blank (`InvalidArgumentException`), and the currency is uppercased,
  - amount must be positive and in the account's currency,
  - a starting balance (when given) must be in the account's currency and not negative.
- Create `InsufficientFundsException` (extends `\DomainException`) for withdrawing more than the balance. Use `InvalidArgumentException` for zero or negative amounts. Use clear messages, because users will see them.
- The id is **given to** the Account. Do not generate it inside the class (you will pass in `bin2hex(random_bytes(4))` from the web layer, and tests can pass `'acc-1'`).

**Quick check:** add lines to `bin/scratch.php`: new account is zero, deposit 100.00, withdraw 30.00 gives 70.00, withdraw 70.01 throws and the balance stays 70.00.

**Done when** there is no way to give an Account a negative balance through its public methods.

---

## Step 6: TransferService

**Build** `App\TransferService` with one method:

```php
public function transfer(Account $from, Account $to, Money $amount): void
```

It withdraws from `$from` and deposits into `$to`.

**Hints**

- **Check everything first, then change balances.** If you withdraw first and the deposit then fails, money disappears. So check these, in this order: the accounts are different, the amount is positive, the currency matches **both** accounts, and `$from` has enough money. Only after all checks pass, call `withdraw` and `deposit`.
- **Same-account trap:** in the website, you will load the `from` and `to` accounts from storage separately. If the user picks the same account twice, you get **two different objects** with the same id. So compare `$from->id() === $to->id()`, not `$from === $to`.
- The service does **not** save anything. Saving belongs to the web layer (Step 10).

**Quick check:** in `bin/scratch.php`, transfer 40.00 from a 100.00 account to a 0.00 one (60.00 and 40.00). Then try the failing cases (too much money, EUR to USD, same account) and print both balances after each one: nothing may have changed.

**Done when** no failing transfer can leave money half moved.

---

## Step 7: Saving accounts to a file

**Build** the `AccountRepository` interface and a `JsonAccountRepository` that stores accounts in `storage/accounts.json`.

```php
interface AccountRepository
{
    /** @return Account[] */
    public function all(): array;

    /** @throws AccountNotFoundException */
    public function find(string $id): Account;

    public function save(Account ...$accounts): void;
}
```

**Hints**

- Create `AccountNotFoundException` (extends `\DomainException`, message like `"Account not found"`).
- `JsonAccountRepository` takes the file path in its constructor: `new JsonAccountRepository(__DIR__ . '/../storage/accounts.json')`.
- Store only plain values, with the balance as an **int of cents**:

  ```json
  { "a1b2c3d4": { "id": "a1b2c3d4", "owner": "Alice", "currency": "USD", "balance": 10000 } }
  ```

- Reading: if the file does not exist, there are no accounts. Use `json_decode(..., true, 512, JSON_THROW_ON_ERROR)`. Rebuild each Account with `new Account($id, $owner, $currency, Money::of($balance, $currency))`.
- Writing: create the `storage/` folder if it is missing, then `file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX)`.
- `save()` takes **several accounts** on purpose: a transfer changes two accounts, and one write means you never save half of a transfer.
- Known limit (fine for practice): two browser tabs saving at the exact same moment could overwrite each other.
- In `public/index.php`, create the repository and `TransferService` once, so `routes.php` can use them.

**Quick check:** in `bin/scratch.php`, save an account, then create a **new** repository object and `find()` it. The balance must survive. Open `storage/accounts.json` and read it.

**Done when** accounts survive between two runs of the script, `find('nope')` throws `AccountNotFoundException`, and `all()` on a missing file returns `[]`.

---

## Step 8: Account list and new account pages

**Build** `GET /accounts`, `GET /accounts/new` and `POST /accounts`.

**Hints**

- List page: a table with owner, currency, balance (`$account->balance()->format()`) and a "View" link to `/account?id=...`. Build links with `urlencode($account->id())`, and print them through `e()`.
- Form page: `<form method="post" action="/accounts">`, a text field `owner`, and a `<select name="currency">` with a fixed list (USD, EUR, GBP).
- `POST /accounts`:
  1. Read the values with `input('owner')` and `input('currency')`.
  2. Check the currency is in your allowed list.
  3. Create `new Account(bin2hex(random_bytes(4)), $owner, $currency)`, then `$repo->save($account)`.
  4. `flash('success', ...)` and redirect.
  5. Wrap it in `try { } catch (\InvalidArgumentException | \DomainException $e)`: on error, `flash('error', $e->getMessage())` and redirect back to `/accounts/new`.
- **Post/Redirect/Get:** after every successful POST, **redirect**, never render a page directly. Otherwise pressing F5 re-sends the form, which for a money app means a double deposit.
- The domain code does the validation (blank owner throws in `Account`). The route only turns exceptions into messages.

**Done when**

- You can create "Alice" (USD) and "Bob" (USD) and see both in the list.
- A blank owner shows a red error and creates nothing.
- Stop and restart the server: the accounts are still there, and `storage/accounts.json` shows them.

---

## Step 9: Account page with deposit and withdraw

**Build** `GET /account?id=...`, `POST /deposit` and `POST /withdraw`.

**Hints**

- Account page: owner, id, a big balance, and two small forms (deposit, withdraw). Each form has `method="post"`, a hidden field `id`, and a text field `amount`.
- Use `<input type="text" name="amount" inputmode="decimal" placeholder="0.00">`, **not** `type="number"`. Number inputs allow things like `1e3` and format by locale. Your `Money::parse()` is the real validator.
- Unknown id: `find()` throws `AccountNotFoundException`. For the page, show the 404 template with `http_response_code(404)`.
- The pattern for both POST routes:

  ```php
  $router->post('/deposit', function () use ($repo) {
      $id = input('id');
      try {
          $account = $repo->find($id);
          $account->deposit(Money::parse(input('amount'), $account->currency()));
          $repo->save($account);
          flash('success', 'Deposit saved.');
      } catch (\InvalidArgumentException | \DomainException $e) {
          flash('error', $e->getMessage());
      }
      redirect('/account?id=' . urlencode($id));
  });
  ```

  Withdraw is the same with `withdraw()`. Notice that **`save()` is only reached if nothing threw**.
- Show a friendlier success message by including the amount (`$money->format()`) and the new balance.

**Done when**

- Deposit 100.00, withdraw 30.00: the page shows `USD 70.00`.
- Withdrawing 70.00 leaves `USD 0.00`.
- Withdrawing one cent more than the balance, `0`, `-5`, `abc` and `12.345` each show a red message, and the balance does not change.
- Pressing F5 after a deposit does **not** deposit again.

---

## Step 10: Transfer page

**Build** `GET /transfer` and `POST /transfer`.

**Hints**

- Form: two `<select>` lists (from, to) that show each account as `Alice, USD 100.00 (a1b2c3d4)` with the account id as the value, plus a text field `amount`.
- If there are fewer than two accounts, show a message with a link to create one instead of the form.
- `POST /transfer`:
  1. Find both accounts with `$repo->find(...)`.
  2. Parse the amount in the **from** account's currency: `Money::parse(input('amount'), $from->currency())`.
  3. Call `$transfers->transfer($from, $to, $amount)`. The service will throw if the currencies do not match or there is not enough money.
  4. **Only then** call `$repo->save($from, $to)`.
  5. Flash a message like `"Moved USD 40.00 from Alice to Bob"` and redirect to `/accounts`.
  6. On an exception: flash the error and redirect back to `/transfer`.
- Create a EUR account too, so you can test the currency error.

**Done when**

- Alice 100.00 to Bob 0.00, transfer 40.00: the list shows 60.00 and 40.00.
- These each show a red error, and **after reloading `/accounts` neither balance has changed**: not enough money, USD account to EUR account, the same account twice, amount `0`, amount `abc`.

---

## Step 11: Safety and polish

**Build** the small protections every real form needs, plus the finishing touches.

**Hints**

- **Escaping test:** create an account with the owner name `<script>alert(1)</script>`. It must appear as plain text on every page (list, account page, transfer drop-downs, flash message). Fix any template that prints a value without `e()`.
- **CSRF** (stops other websites from posting to your forms):
  - Add `csrf_token()` (stores `bin2hex(random_bytes(16))` in `$_SESSION` the first time) and `csrf_field()` (returns `<input type="hidden" name="_csrf" value="...">`) to `helpers.php`.
  - Add `<?= csrf_field() ?>` to **every** form. (This is the one place a `<?= ?>` needs no `e()`, because you built the HTML yourself. The token value inside it is safe.)
  - In `Router::dispatch`, for POST requests, compare `input('_csrf')` with the session token using `hash_equals()`. On failure send `http_response_code(400)` and stop.
- **Errors:** wrap the dispatch in `try { } catch (\Throwable $e)`: send status 500 and show "Something went wrong" (while learning, you may also show the message). Domain and input errors are already handled inside the routes.
- **GET never changes data.** Check that every form that changes something is a POST.
- **Polish ideas:** right-align the amounts, colour a zero balance grey, add "Back to accounts" links, disable the submit button after a click, add a page `<title>` per page (`$title`).

**Done when** the script test shows as text, a POST without the token gets a 400, a URL like `/account?id=nothing` shows the 404 page, and a deliberately broken route shows your 500 page instead of a blank screen.

---

## Step 12: Acceptance checklist

Do these by hand in the browser. **Every row will become a unit test in the next phase.**

| # | Do this | Expect |
|---|---|---|
| 1 | Create Alice (USD) | appears with `USD 0.00` |
| 2 | Create an account with a blank owner | red error, nothing created |
| 3 | Deposit `100` into Alice | `USD 100.00` |
| 4 | Deposit `0` / `-5` / `abc` / `12.345` | red error, balance unchanged |
| 5 | Withdraw `30` | `USD 70.00` |
| 6 | Withdraw exactly `70` | `USD 0.00` |
| 7 | Withdraw `0.01` from a zero balance | red error "insufficient funds", balance unchanged |
| 8 | Create Bob (USD), fund Alice with `100`, transfer `40` Alice to Bob | Alice `60.00`, Bob `40.00`, total still `100.00` |
| 9 | Transfer `500` Alice to Bob | red error, both balances unchanged |
| 10 | Create Carol (EUR), transfer `10` Alice to Carol | red error, both balances unchanged |
| 11 | Transfer `10` from Alice to Alice | red error, balance unchanged |
| 12 | Press F5 after a successful deposit | no second deposit |
| 13 | Stop and restart the server | all accounts and balances are still there |

**Done when** all 13 rows behave as listed. The website is finished.

**Optional stretch ideas** (each one is also good test material later):

- A "Total balance per currency" line under the account table. Group by currency first: adding USD to EUR throws on purpose.
- A transaction history per account (a list of "deposit / withdraw / transfer" entries saved with each account).
- Pretty URLs like `/accounts/a1b2c3d4` (needs a route with a `{id}` placeholder in your router).
- Keep what the user typed in the form when an error sends them back.

---

## Troubleshooting

| Symptom | Likely cause and fix |
|---|---|
| Blank white page | Start the server with `-d display_errors=1`, and read the terminal where the server runs: PHP logs every error there |
| `Class "App\Money" not found` | File name, class name and namespace must match exactly (case counts). Run `composer dump-autoload` |
| `Call to undefined function e()` | The `files` entry is missing in `composer.json`, or you did not run `composer dump-autoload` |
| `/accounts/new` gives the server's own 404 | Start with the router script: `php -S localhost:8000 -t public public/index.php` |
| "Address already in use" | Another server uses the port. Use `localhost:8080` |
| "Headers already sent" | Something was printed before `header()` / `session_start()`: a space or blank line before `<?php`, or after a closing `?>` |
| Flash message never shows | `session_start()` must run in `public/index.php` before any output |
| Deposit happens twice on refresh | The POST route renders a page instead of redirecting |
| `TypeError` when a form is posted oddly | Read form values with `input()`, not directly from `$_POST` |
| Edited `composer.json`, nothing changed | Run `composer dump-autoload` |

---

## Next: unit tests

When Step 12 passes, commit your work. Then continue with the unit-test plan, in this order. The website code is already shaped for it.

| Test target | Where the practice comes from |
|---|---|
| `Money` (incl. `parse`) | data providers: put the `parse` table and the `format` table straight into `#[DataProvider]` methods |
| `Account` | `setUp()`, state changes, boundary tests |
| `TransferService` | "nothing changed after a failure" and the total-money invariant |
| Repository | write an `InMemoryAccountRepository` (a fake). Test `JsonAccountRepository` with a temp file |
| Acceptance checklist (Step 12) | each row is a ready-made test case |

Install PHPUnit only when you get there:

```powershell
composer require --dev phpunit/phpunit:^11
```

Add `"autoload-dev": { "psr-4": { "App\\Tests\\": "tests/" } }` to `composer.json`, run `composer dump-autoload`, and generate the config with `vendor\bin\phpunit --generate-configuration`.

If you get stuck on a step, paste your code and the error here and ask for a hint.
