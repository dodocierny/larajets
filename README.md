# Larajets

Project management application: REST API on Laravel 13, PHP 8.6 and MariaDB.

## Local setup

Everything runs in Docker; no PHP on the host is needed.

```bash
make init          # DESTRUCTIVE (asks first): build, install, migrate
make docker-up     # start containers
make show-config   # URLs and DB credentials
make help          # every target
```

`make project-code-review` is the full QA gate: composer lint, Rector,
PHP-CS-Fixer, PHPStan level 9, PHPUnit and an advisory line-length check.

## Local ports

| port | service |
|---|---|
| 10200 | API over HTTP |
| 10201 | API over HTTPS (self-signed) |
| 10202 | MariaDB |
| 10203 | Mailpit SMTP |
| 10204 | Mailpit UI |
| 10205 | Adminer |
