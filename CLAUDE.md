# CLAUDE.md

Larajets: a multi-company project management application (projects,
tasks, time tracking). REST API only for now, on Laravel 13 / PHP 8.6 /
MariaDB 13.1; a Vue company app and a superadmin admin zone come later
on top of the same code.

Last full refresh of this file: 2026-11-28. Keep it light: detail
belongs in `docs/`.

## Non-negotiables

1. `make project-code-review` (composer lint + Rector + PHP-CS-Fixer +
   PHPStan level 9 + PHPUnit + advisory PHPCS line length) must pass
   after every code change, before reporting work as done. PHPUnit must
   print plain `OK (N tests, N assertions)`.
2. All PHP runs **inside containers**: `docker compose exec app …` or
   the Make targets wrapping it. Never host PHP.
3. **Comments: zero by default.** Bare type docblocks
   (`@param`/`@return`/`@throws`/`@var`) where PHPStan needs them are
   not comments. A prose comment is allowed only when a competent PHP
   developer would be *wrong* about the code without it.
4. Never mark classes `final`.
5. No code changes without an explicit task: analyse, report options,
   wait. Discuss before introducing any new convention.
6. Never run `make init` or `make reset`: both are destructive and ask
   for a typed confirmation. The user runs them.
7. When a fact in `docs/*.md` changes, update that file in the same
   change set. The docs are the contract, not a snapshot.

## Topic docs: read before touching the area

| doc | read before |
|---|---|
| [docs/application.md](docs/application.md) | designing any feature: companies, roles, clients, projects, tasks, time tracking, limits, delete policy |
| [docs/data-model.md](docs/data-model.md) | adding a model, table or migration |
| [docs/architecture.md](docs/architecture.md) | placing any class; modules, layers, services, repositories, transactions, company states and limits |
| [docs/naming.md](docs/naming.md) | naming or renaming any class, method, route, error code or column |
| [docs/api.md](docs/api.md) | adding or changing an endpoint; the envelope, the contract, errors, requests and responses |
| [docs/testing.md](docs/testing.md) | writing, moving or changing a test |
| [docs/tech-stack.md](docs/tech-stack.md) | adding or upgrading a dependency; the PHP 8.6 tool gaps |
| [docs/frontend.md](docs/frontend.md) | anything under `frontend/`: the Vue company app (plan, not built yet) |
| [docs/local-environment.md](docs/local-environment.md) | Docker, ports, Make targets, env files, `.http` flows, the Boost MCP server |

## Skills

Repo-local Claude Code skills live in `.claude/skills/`:

- `qa-gate`: running the gate and reading its failures. Use before
  reporting any code change as done.
- `code-naming`: choosing names and folders; the rename sweep.
- `api-endpoint`: the build order of an endpoint.
- `model-and-schema`: a table, migration, model, builder, repository.
- `writing-tests`: where a test goes and how to prove a refusal or a
  rollback.
- `project-review`: reviewing a change or a module, and checking an
  external review.

The reference for every pattern is the `Client` module with its API
feature and tests.

## Commands

```bash
make docker-up             # start containers
make project-code-review   # full QA gate (run before "done")
make project-tests         # PHPUnit only (FILTER=name for one class)
make project-http-flows    # .http flows against the running stack
make show-config           # URLs + DB credentials
```

One-off artisan/composer: `docker compose exec app php artisan …`.
Use the Boost `search-docs` tool before relying on memory for any
Laravel or package API.
