# API

Read before adding or changing an endpoint, a request or response
shape, an error code or the API contract. The reference feature is
`app/Api/V1/Client/`.

## Rules of the wire

- Routes live in `routes/api.php` under `/api/v1`, named `api.v1.*`.
- **Envelope:** a response carries `metadata` plus exactly one of
  `data` or `error`, never both, never neither. `metadata` is
  `{status, pagination?}` with status `ok` or `error`; `pagination`
  is `{page, perPage, total}` and present only on a list. `error` is
  `{code, message, violations?}`.
- **The contract is `docs/api/openapi.yaml`** (OpenAPI 3.0.3, written
  by hand). Every endpoint, status code and field is described there,
  and objects are closed (`additionalProperties: false`). The base
  test case validates each response of a named `api.v1.*` route
  against it, so an undocumented endpoint, status or field fails the
  test that produced it. Change the file in the same change set as
  the endpoint.
- **The documentation page is `/docs/`**: a static page
  (`public/docs/index.html`) with a login form. It logs in through
  `POST /api/v1/auth/login`, reads the contract from
  `GET /api/v1/docs/openapi` and renders it with the committed Redoc
  script (telemetry disabled). Only users with the `api-doc-viewer`
  company role (and the superadmin) get the contract; the page itself
  holds no documentation.
- **Authentication:** `POST /api/v1/auth/login` answers a Sanctum
  token; every other endpoint except `status` takes it as a Bearer
  token (`auth:sanctum`). There is no session, cookie or web guard.
  Login is throttled to 10 requests per minute. A token lives 24
  hours (`auth.token_lifetime_minutes`, env
  `AUTH_TOKEN_LIFETIME_MINUTES`); the login response carries
  `expiresAt`, an expired token answers `401 UNAUTHENTICATED`, and a
  user's expired tokens are deleted at their next login. A token of
  an inactive user or of a deactivated company answers `401` too.
- A request body is plain JSON in camelCase, without an envelope.
- **Lists** take `page`, `perPage` (default 25, at most 100) and
  `sort`: one field name from the endpoint's fixed list, prefixed
  with `-` for descending (`sort=-name`). A boolean query
  parameter accepts `true`, `false`, `1` and `0`. A filter on a field
  carries that field's name (`isActive=true` filters `isActive`);
  `search` is the only filter that is not a field.
- **Locale:** `SetLocaleMiddleware` sets it per request from the
  logged-in user's locale, else from `Accept-Language`, else English.
  Only `violations[].message` is translated (`lang/en`, `lang/sk`);
  it is field-neutral ("This value is required."), because the
  violation names its field. `error.message` stays the English
  sentence of the code: a client translates by `error.code`. A
  validation rule used for the first time needs its message added to
  both `lang/*/validation.php` files.

## Errors

- `error.code` is an `ApiErrorCode` case: a stable identifier a client
  branches on. `error.message` is the code's own authored sentence
  (`ApiErrorCode::message()`).
- `error.violations` is present only when the failure belongs to
  submitted values; a violation is `{field?, message}`.
- **Every throwable is rendered by `ApiExceptionRenderer`**, wired in
  `bootstrap/app.php`, for every URL of the application. An internal
  exception message never reaches the client: an unexpected fault
  answers `INTERNAL_ERROR` with the fixed sentence.
- A domain exception implements `DomainExceptionInterface` and is
  mapped to an `ApiErrorCode` and a status only in
  `ApiExceptionRenderer`; an unmapped one answers `INTERNAL_ERROR`.
- A broken business rule that an API request already checks is mapped
  to `422 VALIDATION_FAILED` with a violation without a field
  (`PasswordTooShortException`): the request answers with the exact
  field first, the mapping is the safety net.

| status | used for |
|---|---|
| 401 | no usable token (`UNAUTHENTICATED`), wrong login (`INVALID_CREDENTIALS`) |
| 403 | not allowed (`FORBIDDEN`), a state that forbids it (`USER_INACTIVE`, `COMPANY_DEACTIVATED`, `COMPANY_READONLY`) |
| 404 | the record is missing or belongs to another company (`CLIENT_NOT_FOUND`) |
| 409 | the request is valid but collides with existing data (`EMAIL_TAKEN`, `USER_LIMIT_REACHED`) |
| 422 | submitted values were rejected (`VALIDATION_FAILED`) |

## Classes of an API feature

In `Api/V1/<Feature>/`: a controller per service with one method per
endpoint, named like the service method
(`ClientController::listClients`), a `*Request` per endpoint with
input, a `*Response` and a `*ResponseMapper` from data class to
response.

- **Controller.** Extends
  `App\Api\Common\Controller\BaseApiController`, the empty common
  parent of the family; another zone names its parent the same way
  (`Base<Zone>Controller`). A feature gets a base controller of its
  own only when two of its controllers share something. A method
  takes the auth user by `#[AuthUser]`, builds the service input
  from the request, calls one service method and returns a response.
  It contains no business rule and never catches exceptions.
- **Request.** Extends
  `App\Api\Common\Transport\Request\BaseApiRequest`, a readonly class
  whose constructor properties are the input, validated by
  attributes. `spatie/laravel-data` is used for API input only:
  `BaseApiRequest` takes the package's creation and validation
  through its interfaces and traits; no class of ours extends the
  package's `Data`. A request names the package only in its
  validation attributes. Its TypeScript generation is not used. A
  boolean query parameter is normalised in the request's
  `prepareForPipeline()` with `QueryBooleanNormalizer`.
- **Response.** A plain readonly class. Responses are built only
  through `ApiResponseFactory` (`ok()`, `page()`, `error()`);
  `ApiResponse::jsonSerialize()` enforces the envelope's exclusivity.
- **The API has its own data classes, designed for the reader.** A
  `*Response` is not a copy of a domain data class: it carries only
  what the caller of that endpoint needs and may know. Internal data
  stays below the API: the superadmin flag, a company's deactivated
  flag and limits, the caller's own `companyId` repeated on every
  record, the system fields. When two endpoints need different views
  of one domain object, they get two response classes. The same
  holds for names: the strings of `sort` live in a `*SortMapper` of
  the API feature, the domain enum has no API string in it. Role and
  locale values are the exception: they are the stored identifiers
  and are shared.
- **Dates** are formatted only in a response mapper
  ([architecture.md](architecture.md), "Code rules").
- **No superadmin endpoints.** The superadmin's use cases
  (`CompanyService::registerCompany()`, `UserAdminService`) exist as
  service methods for the later admin zone and are tested at service
  level in `tests/Application/<Module>/Service/`.

## Adding an endpoint

The order that keeps every step checkable:

1. **Contract.** Describe the path, its request, every status it can
   answer and the response schema in `docs/api/openapi.yaml`. A write
   endpoint of a company lists `403` as `ForbiddenOrReadonly`.
2. **Service method** in the domain module, with its data classes,
   authorization and exceptions ([architecture.md](architecture.md),
   "Module pattern").
3. **Request** class, when the endpoint has input.
4. **Response** class and its mapper method; a `*SortMapper` entry
   for a new sort field.
5. **Controller** method, named like the service method.
6. **Route** in `routes/api.php`, named `api.v1.<things>.<action>`,
   inside the `auth:sanctum` group.
7. **Errors.** A new domain exception gets a branch in
   `ApiExceptionRenderer`. A new error code is four edits: the
   `ApiErrorCode` case, its sentence in `message()`, the renderer
   branch and the `code` enum in the contract.
8. **Tests** in the controller's test class
   ([testing.md](testing.md)).
9. **`.http` flow:** add the request to the feature's file in
   `http/flows/` ([local-environment.md](local-environment.md)).
10. **Docs:** a new rule or feature goes to
    [application.md](application.md); the frontend's gap list in
    [frontend.md](frontend.md) when the endpoint closes one.
