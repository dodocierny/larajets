# Tech stack

Versions and packages, and what each is for. Read before adding,
removing or upgrading a dependency. Exact installed versions:
`composer.lock`; image versions: `compose.yaml` and
`docker/php/Dockerfile`.

## Platform

| part | version | note |
|---|---|---|
| PHP | 8.6 (FPM, Alpine) | |
| Laravel | 13 | API only: no views, no frontend build |
| MariaDB | 13.1 | |
| Nginx | 1.31 | local stack only |
| Redoc | 3.2 | the standalone script committed as `public/docs/redoc.standalone.js`; renders the API contract at `/docs/` |

Production is not dockerized. Docker exists for local development
only ([local-environment.md](local-environment.md)).

## Application packages

| package | for |
|---|---|
| `laravel/sanctum` | API tokens per user; in use |
| `spatie/laravel-permission` | company roles; in use |
| `spatie/laravel-data` | conversion and validation of API input, through `BaseApiRequest` ([api.md](api.md)); in use |
| `spatie/laravel-activitylog` | task history; installed, not wired yet, its migration is not published |

Spatie is the preferred vendor when a package is needed.

**Known, not installed:** `owen-it/laravel-auditing` keeps an audit
trail of model changes (who, when, old and new values) in an `audits`
table. It is a candidate for later, next to the `created_by` /
`updated_by` columns ([data-model.md](data-model.md)), which only say
who touched a row last. Version 14.0.7 resolves on this stack (Composer
dry run, 2026-11-28); it has not been run here. To settle when it is
taken up: it overlaps with the installed `spatie/laravel-activitylog`;
its migration assumes integer ids, ours are ULIDs; role changes and
bulk updates are not recorded on their own; the password hash must be
excluded.

## Development packages

| package | for |
|---|---|
| `phpunit/phpunit` | tests |
| `barryvdh/laravel-ide-helper` | model column and builder autocompletion for the IDE (`make project-ide-helper`) |
| `osteel/openapi-httpfoundation-testing` | validates API responses in tests against `docs/api/openapi.yaml` |
| `larastan/larastan`, `phpstan/phpstan-phpunit` | static analysis, level 9 |
| `rector/rector` | automated refactoring checks |
| `friendsofphp/php-cs-fixer` | code style (`@Symfony` rule set) |
| `squizlabs/php_codesniffer` | advisory line-length check (140) |
| `spatie/laravel-ray` | debug output to the Ray desktop app (`ray($value)`); never left in committed code |
| `laravel/boost` | MCP server for AI agents ([local-environment.md](local-environment.md)) |

Laravel's own `laravel/pint` and `laravel/sail` are deliberately not
used: PHP-CS-Fixer and the project's own Docker setup replace them.

## Where PHP 8.6 is ahead of the tools

| tool | state | consequence |
|---|---|---|
| Xdebug | supports 8.6 from version 3.6, not released | image is built without it (`WITH_XDEBUG=0`): no step debugging, no coverage report |
| ParaTest | does not allow 8.6 | not installed; tests run in one process |
| PHP-CS-Fixer | knows syntax up to 8.5 | runs with `setUnsupportedPhpVersionAllowed(true)` and prints a warning on every run |

Each is undone when the tool releases 8.6 support: set
`WITH_XDEBUG=1` in `.env` and rebuild; add `brianium/paratest`; remove
the one line in `.php-cs-fixer.dist.php`. Do not work around them with
platform overrides.
