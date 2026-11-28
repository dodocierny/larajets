---
name: api-endpoint
description: Adding or changing an /api/v1 endpoint: contract, service method, request, response, mapper, controller, route, error codes, tests and the .http flow. Use before adding any API route or touching a request or response shape, an error code or docs/api/openapi.yaml.
---

# Building an API endpoint

The rules are [docs/api.md](../../../docs/api.md); the layers below
the API are in [docs/architecture.md](../../../docs/architecture.md)
("Module pattern"). This skill is the build order and the mistakes
that have already happened here. The reference is the `Client`
feature: copy its structure, never its names.

## Before writing

- An endpoint is a feature decision. Without an explicit task,
  describe it and wait.
- Decide who may call it and what a caller of another company, a
  plain user and a read-only company get. Those answers become tests.
- The superadmin gets no endpoint: such a use case is a service
  method only, tested at service level.

## Build order

1. **Contract** in `docs/api/openapi.yaml`: path, request body or
   query parameters, the response schema, every status. Objects are
   closed. A company write lists `403` as `ForbiddenOrReadonly`.
2. **Domain** (load `model-and-schema` when a table is involved):
   data classes, repository method, authorization method, exception,
   service method. The service method starts with
   `resolveCompanyIdForRead()` or `resolveCompanyIdForWrite()`.
3. **Request** extending `BaseApiRequest`: constructor properties
   with validation attributes, defaults for optional input.
4. **Response** class designed for the reader, plus the mapper
   method. Leave out what the caller may not know or already knows.
5. **Controller** method named like the service method: `#[AuthUser]`
   first, build the input, call the service, answer through
   `ApiResponseFactory`.
6. **Route** in the `auth:sanctum` group, named
   `api.v1.<things>.<action>`.
7. **Errors:** a renderer branch per new domain exception.
8. **Tests** (load `writing-tests`).
9. **`.http` flow** in `http/flows/<feature>.http`.
10. **Gate** (load `qa-gate`), then `make project-http-flows`.

## Mistakes that have happened

- **A new error code is four edits:** the `ApiErrorCode` case, its
  sentence in `message()`, the branch in `ApiExceptionRenderer`, the
  `code` enum in the contract. PHPStan catches a missing `message()`
  arm; the contract test catches a missing enum value; nothing
  catches a missing renderer branch except a test of the refusal.
- **An exception thrown inside a `TransactionRunner` closure is
  invisible to PHPStan.** Add its `@throws` by hand to the service
  method and to the controller method.
- **A validation rule used for the first time has no message.** Add
  it to `lang/en/validation.php` and `lang/sk/validation.php`,
  field-neutral.
- **A boolean query parameter arrives as a string.** Normalise it in
  the request's `prepareForPipeline()` with `QueryBooleanNormalizer`.
- **Sort strings belong to the API.** The request lists them in
  `#[In([...])]`, the `*SortMapper` turns them into the domain enum,
  the repository matches on the enum. The enum carries no string of
  the API.
- **A response copied from the data class leaks.** `companyId`, the
  superadmin flag, a company's deactivated flag and limits, and the
  system fields stay out.
- **A business rule only in the request is not enforced.** The rule
  lives in the service; the request may repeat it for a violation on
  the exact field.
- **A filter named differently from its field** (`active` for
  `isActive`) is a bug in the contract.
- **The flows need the demo users.** A freshly initialised database
  has none: `docker compose exec app php artisan db:seed`, then run
  the flows. Seeding changes local data, so say that it was done.

## Done means

- The gate prints plain `OK (N tests, N assertions)`.
- `make project-http-flows` passes.
- The contract, `docs/application.md` (a new rule) and
  `docs/frontend.md` (a closed gap) are updated in the same change
  set.
