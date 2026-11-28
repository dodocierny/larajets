---
name: project-review
description: Reviewing code in this project: a diff, the working tree, a whole module or a change just written. Use when asked to review code, before reporting a change set as done, and when checking an external review's findings.
---

# Project review

A review judges the change against the project's contracts,
`docs/*.md` and `CLAUDE.md`, and reports findings with evidence.
Findings are proposals: a fix is a code change and waits for the
user's explicit go.

## Procedure

1. **Scope.** Read the change with read-only git (`git status`,
   `git diff`). Never commit, stash, reset or check out. Understand
   what task the change solves and whether it stays inside it:
   "exactly what was confirmed, nothing more".
2. **Naming and placement:** the audit in the `code-naming` skill.
3. **The lens below**, file by file. Cite the doc a finding breaks.
4. **Docs contract.** A changed fact must be changed in its
   `docs/*.md`, and a changed endpoint in `docs/api/openapi.yaml`,
   in the same change set.
5. **Gate** (`qa-gate` skill), and `make project-http-flows` when an
   endpoint changed.

## Lens

**Layers**
- No model or builder outside `Repository/`; a model imported only
  by its own module's repositories.
- No `App\Api\*` import in a domain module; no HTTP below `Api/`.
- No `Illuminate\Database\*` in a service: atomic steps go through
  `TransactionRunnerInterface`. A repository opens no transaction
  and calls no other repository.
- A controller method: input, one service call, response. No rule,
  no `catch`.

**Use cases**
- A company use case starts with `resolveCompanyIdForRead()` or
  `resolveCompanyIdForWrite()`; a write using the read variant is a
  bug.
- Permission is asked from the `*Authorization` class and refused
  with `AccessDeniedException`.
- A rule that must hold for every caller is in the service, not only
  in a request or a command.
- More than one write is wrapped; a limit check locks first.
- Every read and update of company data passes the company id; a
  record of another company is "not found".

**API**
- Responses only through `ApiResponseFactory`; nothing internal in a
  `*Response`.
- A new error code in all four places
  ([docs/api.md](../../../docs/api.md)).
- `@throws` complete, including exceptions thrown inside a
  transaction closure.

**Storage**
- The four system fields on a new table; never read as business
  data.
- `CarbonImmutable` only; an HTTP status as a
  `Response::HTTP_*` constant.

**Tests**
- One test class per tested class, same name and namespace.
- A refusal asserts the stored state, not only the status.
- An atomic use case has a rollback test.

**Style**
- `declare(strict_types=1)`; `readonly` services, controllers and
  data classes; never `final`.
- Zero comments by default; type docblocks are not comments. Never
  remove or rewrite a comment the user wrote.

## Reviewing a whole module

A diff does not show what was already there. For a module:

1. Read its docs first; each sentence is a claim to check in the
   code.
2. Compare it with `Client`, the reference: same folders, same
   shapes of names, same order of steps in a service method.
3. Count the public methods of each service and repository; past
   about eight, look for a split by task group or stored thing.
4. Look for what only shows with real data: a list without paging,
   a `LIKE` on an unindexed column, a count without the company id.

## Checking an external review

When the user pastes someone else's findings:

- Verify every factual claim against the files before agreeing;
  quote what was found.
- A claim about concurrency or the database is checked by
  experiment on scratch tables in the test database, dropped
  afterwards.
- Say plainly where an earlier change of your own was the mistake.
- Separate what is wrong now from what is a forecast for later
  modules.

## Do not flag: deliberate states

- No superadmin endpoints; those use cases are service methods.
- No Laravel Gate, policies, form requests or Eloquent factories.
- No command, query or handler classes.
- `spatie/laravel-data` only behind `BaseApiRequest`.
- `AuthUserRepository` reads the user's company through the model
  relation.
- `UserRepositoryInterface` has ten methods; a split is due when the
  next one arrives.
- `ApiExceptionRenderer` renders every URL as JSON and grows by one
  branch per exception; both are revisited with the admin zone.
- The `api-doc-viewer` role and the `ApiContract*` classes keep
  their names.
- `spatie/laravel-activitylog` is installed and not wired.
- PHP-CS-Fixer's "supports PHP syntax only up to 8.5" line.

## Reporting

Order findings by severity, each with `file:line` and the rule it
breaks. Keep correctness apart from style. A clean review says so;
do not invent findings.
