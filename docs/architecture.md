# Architecture

Read before adding any module, class or endpoint. This file describes
the code as it stands and the direction agreed for it. The
write/read pattern is settled by the first reference entity; the
section "Agreed direction" is replaced by the real rules then.

## Folder laws

- **Flat modules under `app/`.** Every class sits in a subfolder named
  by concern (`Controller/`, `Request/`, `Response/`, `Enum/`,
  `Data/`, `Exception/`, …); nothing lives at a module root. A concern
  gets its folder even for a single class.
- **`Core/` is the exception:** a flat folder of framework plumbing
  (service providers and the like), classes directly at its root.
- **`Common/` vs `Core/`:** `Common/` holds domain code shared across
  modules; `Core/` holds code that exists only because of the
  framework.
- **`Api/` is the HTTP layer.** Domain modules never import anything
  from `App\Api\*`.
- Laravel's stock folders (`app/Http`, `app/Models`, `app/Providers`)
  are not used. The default `User` model is gone on purpose;
  `config/auth.php` still names `App\Models\User` until the user
  module exists.

## Module map

| module | holds |
|---|---|
| `Core/` | `AppServiceProvider` |
| `Common/` | `Data/ViolationData`, the field/message pair of a rejected value |
| `Api/Common/Transport/` | the response envelope and the exception renderer |
| `Api/V1/<Feature>/` | one folder per exposed feature: `Controller/`, `Request/`, `Response/` |

## API

- Routes live in `routes/api.php` under `/api/v1`, named `api.v1.*`.
- **Envelope:** a response carries `metadata` plus exactly one of
  `data` or `error`, never both, never neither. `metadata` is
  `{status}` with `ok` or `error`. `error` is
  `{code, message, violations?}`.
- Responses are built only through `ApiResponseFactory`.
  `ApiResponse::jsonSerialize()` enforces the exclusivity.
- `error.code` is an `ApiErrorCode` case: a stable identifier a client
  branches on. `error.message` is the code's own authored sentence.
- `error.violations` is present only when the failure belongs to
  submitted values; a violation is `{field?, message}`.
- **Every throwable is rendered by `ApiExceptionRenderer`**, wired in
  `bootstrap/app.php`, for every URL of the application. An internal
  exception message never reaches the client: an unexpected fault
  answers `INTERNAL_ERROR` with the fixed sentence.
- A controller parses input, calls one class and returns a response.
  It contains no business rule and never catches exceptions.

## Code rules

- `declare(strict_types=1)` in every file of ours.
- `readonly` classes with promoted constructor properties for
  services, controllers and data carriers.
- No `final` classes. No comments by default.
- An HTTP status in `app/` is a
  `Symfony\Component\HttpFoundation\Response::HTTP_*` constant, never
  a literal.

## Tests

- `tests/Unit/` and `tests/Application/` mirror the `app/` tree.
- A unit test extends PHPUnit's `TestCase` and boots nothing. An
  application test extends `Tests\TestCase` and goes through HTTP.
- PHPUnit runs strict: a warning, notice, deprecation or risky test
  fails the run.

## Agreed direction (not built yet)

Decided in discussion, to be proven on the first reference entity:

- One module per domain area (`Company/`, `User/`, `Client/`,
  `Project/`, `Task/`, `TimeEntry/`).
- **No HTTP in any service.** Only `Api/` knows requests and
  responses; everything below receives and returns data classes.
- **Writes and reads are separate paths.** A write is a command data
  class handled by one handler class, called directly without a bus. A
  read is a query class that returns data classes.
- **Eloquent models stay minimal:** table, casts and relations only.
  Query scopes live in a custom builder class per model; rules live in
  handlers and policies.
- **Repositories:** an interface with an Eloquent implementation;
  code depends on the interface.
- **Domain exceptions carry no HTTP knowledge** and are mapped to
  error codes only in `Api/`.
- Console commands live in `Cli/` and, like controllers, only parse
  input, call one class and render.
- Every request is scoped to the logged-in user's company; there is no
  company in a URL.
