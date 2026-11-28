# Naming

Read before creating or renaming a class, a method, a route, an error
code or a column. The reference for every name below is the `Client`
module and its API feature.

## Principles

- **The namespace names the layer, the class name names the thing and
  the kind.** A class under `App\Api\` carries no "Api" in its name
  because of where it sits: `ClientController`, not
  `ClientApiController`, and likewise for requests, responses and
  mappers. The later admin zone has its own namespace and may have a
  `ClientController` of its own. "Api" stays where it is the subject
  of the class (`ApiResponse`, `ApiErrorCode`, `ApiExceptionRenderer`).
- **Thing first, then what it is.** `ClientCreateData`,
  `ClientListCriteria`, `ClientCreateRequest`, `ClientNotFoundException`:
  the classes of one thing sort together and read the same way in
  every layer.
- **A Laravel term names only a Laravel thing.** A class of ours
  carries Laravel's name for a kind of class only when it is that
  kind: it extends or implements the Laravel type or is registered
  with the framework as one (`*EloquentBuilder`, `*Middleware`, a
  model). Our own constructs get their own words, so a Laravel
  developer is never misled about how a class is wired:
  `*Authorization`, not `*Policy`; `*Fixture`, not `*Factory`.
- **`Request` and `Response` are HTTP words and stay.** An API input
  class is `<Thing><Action>Request` (`ClientCreateRequest`,
  `ClientListRequest`, `PasswordChangeRequest`), thing first like the
  data classes (`ClientCreateData`), not verb first like Laravel's
  form requests. No class extends Laravel's `FormRequest`, and a
  controller never takes `Illuminate\Http\Request`; every request
  class extends `BaseApiRequest`.
- **One word per idea, everywhere.** A filter on a field carries the
  field's name in every layer: the query parameter, the request, the
  criteria and the data class all say `isActive`.

## Class names by kind

Domain module (`app/<Module>/`):

| folder | name | example |
|---|---|---|
| `Model/` | the thing, no suffix | `Client` |
| `Model/` | `<Thing>EloquentBuilder` | `ClientEloquentBuilder` |
| `Repository/` | `<StoredThing>Repository` + `<StoredThing>RepositoryInterface` | `ClientRepository`, `UserCredentialsRepository` |
| `Repository/` | `<Thing>DataMapper`: model to data class, shared by several repositories | `UserDataMapper` |
| `Service/` | `<TaskGroup>Service`: a group of related use cases | `ClientService`, `CurrentUserService`, `UserAdminService` |
| `Service/` | `<Thing>Authorization` | `ClientAuthorization` |
| `Service/` | a helper used by several services: the doer of its one job | `UserRegistrar`, `UserEmailNormalizer`, `AuthUserCompanyResolver`, `PasswordRequirement` |
| `Data/` | `<Thing>Data` (result), `<Thing>CreateData`, `<Thing>UpdateData` (write input) | `ClientData`, `ClientCreateData` |
| `Data/` | `<Thing>ListCriteria`: filters, sort and page of a list | `ClientListCriteria` |
| `Enum/` | the thing, no suffix | `CompanyRole`, `ClientSort`, `Locale` |
| `Exception/` | `<Thing><Problem>Exception` | `ClientNotFoundException`, `UserLimitReachedException` |
| `Cli/` | `<Thing><Action>Cli` | `SuperadminCreateCli` |
| `Contract/` (in `Common/`) | `<Thing>Interface` | `TransactionRunnerInterface` |

API feature (`app/Api/V1/<Feature>/`):

| folder | name | example |
|---|---|---|
| `Controller/` | `<Thing>Controller`, one per service | `ClientController`, `CurrentUserController` |
| `Request/` | `<Thing><Action>Request` | `ClientUpdateRequest` |
| `Response/` | `<Thing>Response` | `ClientResponse`, `CurrentCompanyResponse` |
| `Service/` | `<Thing>ResponseMapper`: data class to response | `ClientResponseMapper` |
| `Service/` | `<Thing>SortMapper`: the API's sort string to the domain enum | `ClientSortMapper` |

Tests: `<TestedClass>Test`, in the tested class's namespace under
`Tests\Application\` or `Tests\Unit\`; `<Thing>Fixture` in
`tests/Support/Fixture/` ([testing.md](testing.md)).

## Chosen words

| we say | not | why |
|---|---|---|
| `AuthUser` (`AuthUserData`, `#[AuthUser]`) | Actor | the authenticated user on whose authority an action runs |
| `CurrentUser` (`CurrentUserService`) | Account | the logged-in user looking at themselves |
| `*Authorization` | Policy | Laravel's policies take models and the Gate; ours take data classes |
| `*ListCriteria` | ListFilter, SearchFilter | it carries filters, sort and page together |
| `*EloquentBuilder` | Builder, QueryBuilder | see below |
| `*Fixture` | Factory | not an Eloquent factory |
| `Documentation` | ApiDoc | the feature; the file it serves is the "API contract" (`ApiContractData`) |
| `*Service` with named methods | Handler, Command, Query | there is no class per use case |

**`*EloquentBuilder` is the name, on purpose.** The class extends
`Illuminate\Database\Eloquent\Builder` and is attached to its model
by `#[UseEloquentBuilder]`. It is not the Builder design pattern, so
plain `*Builder` misleads; and it is not `*QueryBuilder`, which in
Laravel means the model-less `Illuminate\Database\Query\Builder`. It
belongs to its model and lives beside it in `Model/`, not in a folder
of its own.

## Method names

| class | method | example |
|---|---|---|
| service | `<verb><Thing>`: `list…s`, `get…`, `create…`, `update…`, or the business verb | `listClients`, `getClient`, `registerCompany`, `changePassword` |
| controller | the same name as the service method it calls | `ClientController::listClients` |
| authorization | `can<Verb>`, returns `bool` | `canCreate`, `canUpdate`, `canListAll` |
| repository | `find…` (null when missing), `paginate…`, `create…`, `update…` (null when missing), `exists…`, `count…`; `lock…` for a locking read | `findInCompany`, `existsByEmail`, `lockLimits` |
| repository | `…InCompany` when the company id scopes the call | `createInCompany`, `paginateInCompany` |
| builder | `where<Condition>`, `orderBy<Field>` | `whereCompany`, `whereNameContains`, `orderByName` |
| mapper | `map<Thing>`, `map<Thing>s` for a list | `mapClient`, `mapClients`, `mapField` |
| helper | `resolve…`, `normalize…`, `register…`; `assert…` when it throws instead of answering | `resolveCompanyIdForWrite`, `assertAcceptable` |

The auth user parameter is always `$authUser` and comes first in a
service method.

## Fields, columns and API names

- A boolean is `is<State>`: `isActive`, `isReadonly`; its column is
  `is_active`. A business date is `<event>At` / `<event>_at`
  (`registeredAt`, `registered_at`).
- Database columns and tables are snake_case, tables plural
  (`clients`); PHP properties and JSON fields are camelCase.
- A URL is a plural noun under `/api/v1` (`/clients`,
  `/clients/{clientId}`); the path parameter is `<thing>Id`. Actions
  on the logged-in user sit under `/auth/me`.
- A route name is `api.v1.<things>.<action>`: `api.v1.clients.list`,
  `.create`, `.get`, `.update`.
- An error code is `<THING>_<PROBLEM>` in upper snake case
  (`CLIENT_NOT_FOUND`, `USER_LIMIT_REACHED`); its enum case is the
  same words in PascalCase (`ApiErrorCode::ClientNotFound`).
- A sort value is the field's API name, `-` in front for descending
  (`name`, `-name`).
