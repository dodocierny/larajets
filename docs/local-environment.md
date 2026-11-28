# Local environment

The Docker stack, its commands and the tools around it. Read before
touching `compose.yaml`, `docker/`, the `Makefile`, the env files or
`http/`.

## Services and ports

| port | service | container |
|---|---|---|
| 10200 | API over HTTP | `larajets-nginx` |
| 10201 | API over HTTPS (self-signed) | `larajets-nginx` |
| 10202 | MariaDB | `larajets-mariadb` |
| 10203 | Mailpit SMTP | `larajets-mailpit` |
| 10204 | Mailpit UI | `larajets-mailpit` |
| 10205 | Adminer | `larajets-adminer` |

`larajets-app` runs PHP-FPM; `larajets-queue` runs the queue worker
from the same image. All PHP runs inside `larajets-app`, never on the
host.

`typst` is a one-shot tool container (profile `tools`, no network)
for building the future PDF handbook. It never starts with
`make docker-up`; run it with `docker compose run --rm typst …`.

The self-signed certificate in `docker/nginx/certs/` is for
`localhost` only and is committed on purpose, so every checkout has
working HTTPS. `make cert-generate` replaces it.

## Commands

`make help` lists every target.

| target | does |
|---|---|
| `make init` | **destructive, asks first**: drops containers, images and volumes, rebuilds, installs, migrates |
| `make reset` | **asks first**: rebuilds containers and images, keeps the database |
| `make docker-up` / `docker-down` / `docker-restart` | start, stop, restart |
| `make docker-ps` / `docker-logs` / `docker-shell` | inspect |
| `make show-config` | URLs and database credentials |
| `make project-code-review` | the full QA gate |
| `make project-tests` | PHPUnit only; `FILTER=ClientControllerTest` runs one class or method |
| `make project-http-flows` | the `.http` flows against the running stack; `FLOW=clients` runs one |
| `make project-ide-helper` | regenerate `_ide_helper_models.php` and the `@mixin` docblocks of the models; needs the database up and migrated |
| `make project-rector-fix`, `make project-csfixer-fix` | apply Rector, apply code style |
| `make queue-restart` / `queue-logs` | the worker does not reload code on its own |

One-off commands: `docker compose exec app php artisan …`,
`docker compose exec app composer …`.

**What gets a Make target.** The Makefile manages the project, not
the application. A target is one of three kinds:

- **environment:** containers, certificates, the local setup
  (`docker-up`, `queue-restart`, `show-config`);
- **procedure:** several steps whose order and options matter
  (`init`, `reset`, `project-code-review`, `project-tests`);
- **fixed tool run:** a development tool everyone must run with the
  same flags (`project-phpstan`, `project-ide-helper`,
  `project-http-flows`).

A thin alias of one application command (`migrate`, `db:seed`, a
generator) does not get a target; it is typed as a one-off command.

## Env files

- `.env.example` is committed and is the whole local setup: the
  Docker values (ports, container user, Xdebug switch) and the Laravel
  values. `make init` copies it to `.env` when that is missing.
- `.env` is not committed. Docker Compose and Laravel both read it, so
  every value is written once.
- Database credentials use Laravel's names (`DB_DATABASE`,
  `DB_USERNAME`, `DB_PASSWORD`); `compose.yaml` reads the same
  variables for the MariaDB container.

- `RAY_HOST=host.docker.internal` lets `ray()` calls in the container
  reach the Ray desktop app on the host.

## Databases

- `larajets_local` is the development database.
- `larajets_local_test` is the test database, created by
  `docker/mariadb/init/01-test-db.sh` on the first MariaDB start and
  named in `phpunit.dist.xml`.

## QA gate

`make project-code-review` runs, in order: composer lint, Rector
(dry-run), PHP-CS-Fixer (check), PHPStan level 9, PHPUnit, and an
advisory PHPCS line-length check. It must pass before a change is
reported as done. How to run it and read its failures: the `qa-gate`
skill (`.claude/skills/qa-gate/SKILL.md`).

## HTTP request files

`http/flows/*.http` are JetBrains HTTP Client requests against the
running stack. They are living documentation of the API, not tests;
PHPUnit is the contract.

- Request files live in `http/flows/`, one per API area; the
  environment file is `http/http-client.env.json` with one
  environment, `local`. Never hardcode a host; use `{{host}}`.
- Every request has a `###` title and a `# @name camelCase`. A file
  starts with a comment saying what the flow does and what it needs.
- A response handler stores ids and tokens as globals for the requests
  after it. Assertions stay light: the status code and one or two
  envelope facts.
- Secrets go to `http/http-client.private.env.json`, which is not
  committed.

- Flows other than `status` log in as a demo user. `docker compose
  exec app php artisan db:seed` creates them once (it does nothing
  when they exist): superadmin `superadmin@larajets.test` and the
  admin of "Demo Company" `admin@demo.larajets.test`, both with the
  password `password`. The demo admin also has the `api-doc-viewer`
  role, so both can log in at `/docs/`. A first real superadmin is
  created with
  `php artisan app:superadmin:create <email> <name>`.

Run in PhpStorm: open the file, pick `local`, run. Without an IDE:
`make project-http-flows`, or one flow with
`make project-http-flows FLOW=status`.

## Laravel Boost (MCP server for AI agents)

`.mcp.json` registers the `laravel-boost` MCP server and runs it
inside the `app` container, so the containers must be up for it to
start.

| tool | use |
|---|---|
| `search-docs` | version-matched Laravel and package documentation; it sends the query and the installed package list to Laravel's hosted service |
| `database-schema`, `database-query`, `database-connections` | read the local database |
| `last-error`, `read-log-entries` | read the local application log |

Boost's own guidelines and skills are deliberately **not** installed:
they describe the stock Laravel layout, which this project does not
follow. Do not run `boost:install` or `boost:update`. Its browser-log
route is switched off with `BOOST_BROWSER_LOGS_WATCHER=false`.
