# Ledger

A small web ledger written in plain PHP 8.3 (no framework), storing its data in Oracle and running in Docker. It is a learning project, built step by step and then covered with PHPUnit tests.

## Features

- Create accounts in USD, EUR or GBP
- Deposit and withdraw, with a refusal when the balance is too low
- Transfer between two accounts of the same currency
- Transaction history for each account
- CSRF protection on every form, escaped output, 404 and error pages
- Money is stored as whole cents, never as floating point

## Quick start

You need Docker Desktop and Git. PHP and Composer are **not** needed on your computer.

```powershell
docker compose up -d --build
docker compose exec web composer install
```

The first start takes several minutes while the images download and Oracle creates its database. Then open <http://localhost:8000>.

If the page reports `ORA-12541` or "no listener", Oracle is still starting. Wait a little and reload.

## Running commands

PHP, Composer and PHPUnit run **inside the `web` container**, so put `docker compose exec web` in front of them. Run `docker compose` and `git` on your computer, in the project folder. Edits to your files show up in the container at once.

To skip the prefix, open a shell in the container (type `exit` to leave):

```powershell
docker compose exec web bash
```

| Task | Command |
|---|---|
| Start | `docker compose up -d` |
| Stop (data is kept) | `docker compose stop` |
| See what is running | `docker compose ps` |
| Watch PHP errors and requests | `docker compose logs -f web` |
| Check the database connection | `docker compose exec web php bin/db-check.php` |
| Run the quick checks | `docker compose exec web php bin/scratch.php` |

The quick checks use the real database and delete their own `scratch-` rows.

## Tests

| What | Command |
|---|---|
| Unit tests | `docker compose exec web composer test` |
| Integration tests | `docker compose exec web composer test:integration` |
| Everything | `docker compose exec web composer test:all` |
| One test, readable output | `docker compose exec web php vendor/bin/phpunit --testdox --filter testFormat` |

- **Unit tests** (`tests/Unit/`) cover `Money`, `Account`, `TransferService` and `LedgerService`.
- **Integration tests** (`tests/Integration/`) run `OracleAccountRepository` and transfers against an in-memory **SQLite** database, so they are fast and leave your data alone. They do not prove that the SQL works on Oracle. `bin/scratch.php` is the check that does.
- **Test helpers** (`tests/Support/`): an in-memory repository, the SQLite schema, seed data and an account builder.

If you change the tables in `docker/oracle-init/`, change `tests/Support/sqlite-schema.sql` to match.

## Project layout

```
public/          index.php (front controller) and CSS
routes.php       all the pages and form handlers
src/             Money, Account, Entry, services, repositories
src/Web/         router and view helpers
templates/       HTML pages
tests/           Unit, Integration and Support
bin/             database check and quick checks
docker/          SQL that creates the tables
```

How a request flows: `public/index.php` connects to the database and loads `routes.php`; a route uses the classes in `src/`, saves through `AccountRepository` and renders a template.

`AccountRepository::save()` writes balances and history lines in one transaction, so a transfer is saved completely or not at all.

## The database

Open an SQL prompt (end statements with `;`, type `exit` to leave):

```powershell
docker compose exec oracle sqlplus ledger/ledger@//localhost:1521/FREEPDB1
```

| Table | Holds |
|---|---|
| `accounts` | id, owner, currency, balance in cents |
| `transactions` | one line for each deposit or withdrawal; a transfer makes one of each |

The scripts in `docker/oracle-init/` run **only when the database is first created**. If you add a table later, run its SQL yourself at this prompt.

## After a change

| You changed | Run |
|---|---|
| A PHP file, template or CSS | nothing, reload the page |
| The `autoload` section of `composer.json` | `docker compose exec web composer dump-autoload` |
| `docker-compose.yml` | `docker compose up -d` |
| `Dockerfile` | `docker compose up -d --build` |

After the web container is recreated, reload open pages before you submit a form.

## Deleting the data

This removes the containers **and the whole database**, every account and history line:

```powershell
docker compose down -v
```

`docker compose down` without `-v` keeps the data.

## Problems

| Symptom | Fix |
|---|---|
| `service "web" is not running` | `docker compose up -d` |
| `composer: executable file not found` | `docker compose up -d --build` |
| `ORA-12541` or "no listener" | Oracle is still starting. Wait, or watch `docker compose logs -f oracle` |
| Port 8000 or 1521 already in use | Stop the other program, or change the left number under `ports` in `docker-compose.yml` |
| `failed to connect to the docker API` | Start Docker Desktop |

## Limitations

This setup is for local development. Do not put it on a public server as it is:

- There is no login: anyone who can reach port 8000 can move money.
- Error pages and PHP show error details to the visitor.
- The database passwords are written in `docker-compose.yml`.
- Balances are not locked while they are changed. Two requests handled at the same moment on the same account could overwrite each other.
- It runs on PHP's built-in development server.

## Guides

- [Building the website](ledger-web-step-by-step.md)
- [Unit testing it](ledger-unit-test-step-by-step.md)
