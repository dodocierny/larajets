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

Production is not dockerized. Docker exists for local development
only ([local-environment.md](local-environment.md)).

## Application packages

| package | for |
|---|---|
| `laravel/sanctum` | API tokens per user |
| `spatie/laravel-permission` | company roles |
| `spatie/laravel-query-builder` | filtering, sorting and includes on API list endpoints |
| `spatie/laravel-data` | data transfer classes |
| `spatie/laravel-activitylog` | task history |

Spatie is the preferred vendor when a package is needed.

**Installed but not wired yet:** all five. Their migrations are not
published, because they depend on the ULID user table that does not
exist yet.

## Development packages

| package | for |
|---|---|
| `phpunit/phpunit` | tests |
| `larastan/larastan`, `phpstan/phpstan-phpunit` | static analysis, level 9 |
| `rector/rector` | automated refactoring checks |
| `friendsofphp/php-cs-fixer` | code style (`@Symfony` rule set) |
| `squizlabs/php_codesniffer` | advisory line-length check (140) |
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
