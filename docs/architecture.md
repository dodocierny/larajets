# Architecture

Read before adding any module or class. This file describes the code
as it stands: where a class goes and how the layers work together.
Its companions are [naming.md](naming.md), [api.md](api.md) and
[testing.md](testing.md). The write/read pattern was built on the
`Client` and `User` modules and reviewed on 2026-11-28. The section
"Module pattern" describes it; it is the standard for every further
module.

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
  are not used. The user model is `App\User\Model\User`.

## Module map

| module | holds |
|---|---|
| `Core/` | `AppServiceProvider`, `TransactionRunner` |
| `Common/` | `Data/ViolationData` (field/message pair of a rejected value), `Data/PageData` (one page of a list), `Model/HasAuthorColumns` and `Service/AuthorContext` (who is recorded as author, [data-model.md](data-model.md)), `Contract/DomainExceptionInterface`, `Contract/TransactionRunnerInterface` (runs steps that succeed or fail together), `Exception/AccessDeniedException`, `Enum/Locale`, `Enum/SortDirection` |
| `Company/` | the company and its registration by the superadmin |
| `User/` | users as records: their management by a company admin and by the superadmin, company roles, the superadmin CLI |
| `Auth/` | who is acting: login and logout, login tokens, passwords, the logged-in user's own data, locale and password, and the auth user |
| `Client/` | clients of a company: the reference module of the module pattern |
| `Api/Common/Transport/` | the response envelope and the exception renderer |
| `Api/V1/<Feature>/` | one folder per exposed feature: `Controller/`, `Request/`, `Response/`, `Service/` (response and sort mappers) |
| `Api/V1/Documentation/` | the whole documentation feature, service and repository included: reading the API contract exists only because of the API, so it is not a domain module |

## API

The HTTP layer has its own document: [api.md](api.md) (envelope,
contract, errors, the classes of an API feature, how to add an
endpoint). What matters for the layers below:

- A controller method parses input, calls one service method and
  returns a response. It contains no business rule and never catches
  exceptions.
- A domain exception implements `DomainExceptionInterface` and knows
  nothing about HTTP; it is mapped to an error code only in
  `ApiExceptionRenderer`.
- There are no superadmin endpoints: those use cases exist as service
  methods for the later admin zone.

## Code rules

- `declare(strict_types=1)` in every file of ours.
- `readonly` classes with promoted constructor properties for
  services, controllers and data carriers.
- No `final` classes. No comments by default.
- Names follow [naming.md](naming.md).
- **Dates are `Carbon\CarbonImmutable`**, imported from Carbon
  itself, not through Laravel's `Illuminate\Support\Carbon` or the
  `Date` facade; the mutable `Carbon` is not used. A model casts a
  date column with `immutable_datetime` (date and time) or
  `immutable_date` (date only), data classes carry `CarbonImmutable`,
  and "now" is `CarbonImmutable::now()`. Dates are stored in UTC. The
  API writes a date with time as ISO 8601 with offset
  (`2026-11-28T09:30:00+00:00`) and a date as `2026-11-28`; only a
  response mapper formats a date.
- An HTTP status in `app/` is a
  `Symfony\Component\HttpFoundation\Response::HTTP_*` constant, never
  a literal.

## Tests

Placement, fixtures and what is tested where: [testing.md](testing.md).
A test class follows the class it tests in name and namespace.

## Module pattern (reference: `Client`)

One module per domain area (`Company/`, `User/`, `Auth/`, `Client/`,
later `Project/`, `Task/`, `TimeEntry/`). **Modules organise the code;
they are not independent parts.** A module may use another module's
services, repository interfaces and data classes, in both directions
(`Auth/` reads the `User` model in its repositories, `User/` asks
`Auth/` to revoke tokens). The layers, from the database up:

| folder | class | rule |
|---|---|---|
| `Model/` | `Client` | casts and relations only; the builder is attached by attribute |
| `Model/` | `ClientEloquentBuilder` | the model's own Eloquent builder, next to its model: every `where`/`order` on the table is a named method here |
| `Repository/` | `ClientRepositoryInterface` + `ClientRepository` | the only place that knows the model: data classes in, data classes out, including the model-to-data mapping; the interface is bound by `#[Bind]`; every read and update takes the company id |
| `Service/` | `ClientService` | a group of related use cases, one named method each (`listClients`, `getClient`, `createClient`, `updateClient`); the auth user is the first parameter; a method resolves the company, asks the authorization class, applies the rule, returns a data class |
| `Service/` | `ClientAuthorization` | beside its service: plain class answering whether the auth user may do it, one `can…` method per decision (`canCreate`, `canUpdate`), returning a bool; on `false` the service throws `AccessDeniedException` |
| `Data/` | `ClientData`, `ClientCreateData`, `ClientUpdateData`, `ClientListCriteria` | readonly result, write inputs and the list criteria (filters, sort, page); the service passes the same input class on to the repository |
| `Exception/` | `ClientNotFoundException` | domain failure without HTTP knowledge |
| `Cli/` | `SuperadminCreateCli` | console command: parses input, calls one service method, renders; discovered from `app/*/Cli` |

The API feature on top of a module (`Api/V1/<Feature>/`: controller,
requests, responses, mappers) is described in [api.md](api.md); the
names of all these classes in [naming.md](naming.md).

- **Services group related tasks; there is no class per use case.** A
  service exists for one reason and its name says it: in `Auth/`,
  `AuthService` (login, logout) and `CurrentUserService` (the
  logged-in user: their data, own locale and password); in `User/`,
  `UserService` (a company's users) and `UserAdminService` (the
  superadmin's work on users). A service with
  more than about eight public methods, or with methods that share
  nothing but the module, is split by task group. A larger
  constructor is the accepted price.
- **Input of a service method:** up to three plain values are
  parameters (`getClient($authUser, $clientId)`); a write with more
  fields takes one `*CreateData`/`*UpdateData`; a list takes one
  `*ListCriteria`. There are no command, query or handler classes.
- **A business rule is enforced in the service, never only at the
  edge.** A rule that must hold for every caller (a company's user
  has at least one company role; a password has at least
  `PasswordRequirement::MIN_LENGTH` characters) throws a domain
  exception from the service that owns the use case, so the API, a command, a seeder and a
  later zone all meet it. An API request may repeat the rule to
  answer with a violation on the exact field; that check is a
  convenience, not the rule.
- **Company states.** A deactivated company is refused where a user
  is authenticated: at login (`COMPANY_DEACTIVATED`) and for every
  token (`AuthUserRepository`). Read-only is decided by the first
  line of every company use case: a read calls
  `AuthUserCompanyResolver::resolveCompanyIdForRead()`, a write calls
  `resolveCompanyIdForWrite()`, which refuses a read-only company
  (`COMPANY_READONLY`). There is no neutral variant, so the choice is
  always made. The state comes with `AuthUserData`
  (`isCompanyReadonly`). The superadmin's services do not use the
  resolver and are not blocked.
- **Company limits.** The service that creates checks the limit
  inside its transaction: it reads the limits with
  `CompanyRepository::lockLimits()`, which locks the company row so
  two simultaneous creations cannot both pass, compares with a count
  from its own repository and throws its own exception
  (`UserLimitReachedException`, `USER_LIMIT_REACHED`). An empty limit
  means unlimited. Each limit has its own error code. **Lock before
  reading:** `lockLimits()` is the first database call of the
  transaction. A plain read before it fixes what the transaction
  sees (MariaDB `REPEATABLE READ`), and the count after the lock
  would miss rows committed while it waited.
- **The service decides what is atomic; it never touches the
  database layer.** Steps that must succeed or fail together run
  inside `TransactionRunnerInterface::run()` (`Common/Contract/`),
  implemented once in `Core/TransactionRunner`; that class is the
  only one calling the connection's `transaction()`. A service wraps
  every use case that makes more than one write, including one
  repository call that writes several tables (a user and its roles).
  Runs may nest: `CompanyService::registerCompany()` wraps the
  company and `UserRegistrar::registerUser()` inside it. A repository
  opens no transaction and calls no other repository. Storage
  failures are not declared in `@throws`.
- **A repository is per stored thing, not per module.** A separate
  table, or a sensitive part of a table, gets its own repository:
  `UserRepository` (user records) in `User/`, and in `Auth/`
  `UserCredentialsRepository` (the password) and
  `AccessTokenRepository` (login tokens). A mapping
  needed by several repositories lives in a `*DataMapper` inside
  `Repository/`. To keep a repository small:
  - a new way of reading a list goes into the `*ListCriteria`, not into
    a new method;
  - a method is added for a new shape of write, not for a new caller;
  - a repository that passes about eight methods is checked for a
    split by stored thing.
- A helper used by several services keeps a name of its own
  (`UserRegistrar`, `AuthUserCompanyResolver`) and holds no use case.
- **Models never leave `Repository/`.** No service, authorization,
  controller or CLI class imports an Eloquent model or a builder. A
  model and its builder are imported only by the repositories of
  their own module; the one exception is `Auth/`, whose repositories
  read the `User` model, because both modules look at the `users`
  table.
- **The auth user is `AuthUserData`**: the authenticated user on
  whose authority an action runs (id, company id, superadmin flag,
  company roles, current token id), built once per request by
  `AuthUserRepository` from the authenticated user. Laravel's Gate and
  model policies are not used: they need the models, which stay
  behind the repositories, and the login guard, which services
  running outside HTTP do not have. They can be added later if a
  need appears.
- **A rule that depends on the record takes the record as its data
  class**, never as a model:
  `canUpdate(AuthUserData $authUser, ProjectData $project)`. A rule
  that depends only on the user takes only the auth user.
- **No HTTP below `Api/`.** Services receive and return data classes.
- **Tenant scoping is explicit.** The company id comes from the auth user
  (`AuthUserCompanyResolver`) and is passed to the repository; there is
  no global scope and no company in a URL. A row of another company
  is "not found", never "forbidden".
- `spatie/laravel-query-builder` is not installed: it reads the HTTP
  request inside the query, which breaks the rule above.
