# Development Workflow

The project includes lightweight shell scripts and Make targets for setup, local development, migrations, tests, and deployment checks.

## Environment variables

Database configuration is read from environment variables through `config/database.php`:

- `DB_DSN`
- `DB_USER`
- `DB_PASSWORD`

`APP_ENV` is also read by `bootstrap/session.php`. When `APP_ENV=production`, session cookies are marked `secure`.

The development scripts expect a `.env.development` file at the project root. The test Make target expects `.env.test`.

## Make targets

| Target | Current behavior |
| --- | --- |
| `make setup` | Runs `scripts/setup.sh`. |
| `make dev` | Runs `scripts/dev.sh`. |
| `make migrate` | Runs `scripts/dev_migrate.sh`. |
| `make migrate-check` | Runs migrations and fails if migrations were applied. |
| `make test` | Runs `php tools/phpunit` with `.env.test` loaded. |
| `make test-check` | Runs tests and stops on failure. |
| `make deploy` | Runs `migrate-check`, `test-check`, then `git push`. |

The `Makefile` references `tools/phpunit`, but the current archive does not include PHPUnit setup files under that path.

## Scripts

### `scripts/setup.sh`

Installs PHP and PostgreSQL packages using `apt`:

```sh
sudo apt install php
sudo apt install postgres
```

### `scripts/dev.sh`

Loads `.env.development` and starts PHP's built-in development server:

```sh
php -S localhost:8080 -t public
```

### `scripts/dev_migrate.sh`

Loads `.env.development` and runs:

```sh
php scripts/migrate.php
```

### `scripts/migrate.php`

Applies SQL migrations from `database/migrations/` and records completed migrations in `public.schema_migrations`.

## Autoloading

The app uses a custom autoloader in `bootstrap/autoload.php`. Classes under the `App\` namespace are resolved to matching paths under `src/`.

For example:

```php
App\Goal\GoalController
```

maps to:

```text
src/Goal/GoalController.php
```

## Local request entry point

During development, `public/index.php` also acts as the router script for PHP's built-in server. If the requested path maps to an actual static file under `public/`, the script returns `false` so PHP serves the file directly.
