---
name: code-naming
description: Choosing names and folders for classes, methods, routes, error codes and columns, and auditing naming in a change. Use before creating or renaming any class or data object, before deciding where a new class goes, and when asked to review naming.
---

# Naming and placement

The rules are [docs/naming.md](../../../docs/naming.md) (names) and
[docs/architecture.md](../../../docs/architecture.md) (folders). Those
files are the contract; this skill is how to arrive at a name that
already fits them. A naming convention is the user's decision: propose
and wait, and when one changes, change the doc in the same change set.

## Finding the name

1. **Find the sibling first.** Open the same kind of class in
   `app/Client/` or `app/Api/V1/Client/` and copy the shape of its
   name, never invent one. If no sibling exists, the name is a new
   convention: stop and ask.
2. **Thing first, then the kind:** `ProjectCreateData`,
   `ProjectListCriteria`, `ProjectCreateRequest`,
   `ProjectNotFoundException`.
3. **Say the class's job in one sentence.** A group of use cases is a
   `*Service`; a single job used by several services is named as its
   doer (`UserRegistrar`); a yes/no about permission is a
   `*Authorization` method. If one sentence does not cover the class,
   it is two classes.
4. **Check the word against Laravel.** If Laravel has a class kind
   with this name and ours is not one (does not extend it, is not
   registered as one), pick another word.
5. **Use the same word in every layer.** Query parameter, request,
   criteria, data class and response say `isActive`; the column says
   `is_active`.

## Placing the class

- A concern folder inside a module, even for one class; nothing at a
  module root.
- Shared by modules and about the domain: `Common/`. Exists only
  because of the framework: `Core/`. Exists only because of the API:
  `Api/`.
- A builder lives beside its model in `Model/`; an authorization class
  beside its service in `Service/`. Do not create a folder per kind
  for them.
- The test goes where the class is, under `tests/Application/` or
  `tests/Unit/`.

## A rename is a sweep

Renaming a class or a word touches more than PHP. Search all of:

- `app/`, `tests/` (the test class is renamed and moved with it),
  `database/`, `routes/`, `bootstrap/`;
- `docs/*.md`, `docs/api/openapi.yaml`, `CLAUDE.md`,
  `.claude/skills/`;
- `http/flows/*.http` and `http/http-client.env.json`;
- `_ide_helper_models.php` when a model or builder is renamed:
  regenerate it with `make project-ide-helper`.

After a move, run `docker compose exec app composer dump-autoload`
and then the gate.

## Names that were tried and rejected

Do not bring these back:

| rejected | use | reason given |
|---|---|---|
| `*Handler`, one class per use case | `*Service` with named methods | too many classes |
| `*Policy` | `*Authorization` | not a Laravel policy |
| `Actor*` | `AuthUser*` | reads like a film actor |
| `Account*` | `CurrentUser*` | unclear what an account is |
| `ApiDoc*` | `Documentation*` | |
| `*ListFilter` | `*ListCriteria` | holds sort and page too |
| `*Builder`, `*QueryBuilder` | `*EloquentBuilder` | not the Builder pattern, not Laravel's query builder |
| `ClientApiController` | `ClientController` | the namespace names the layer |
| `CreateClientRequest` | `ClientCreateRequest` | thing first; verb first is Laravel's form-request habit |
| `active` beside `isActive` | `isActive` everywhere | one word per idea |
| `EloquentBuilder/`, `Authorization/` folders | `Model/`, `Service/` | the class belongs to its model or service |

## Auditing a change

For every new or renamed name in the diff:

- Does a sibling of the same kind have the same shape?
- Is it thing first?
- Is any Laravel word used for a non-Laravel thing?
- Does a class under `App\Api\` carry "Api" without being about the
  API itself?
- Does the test class match the tested class in name and namespace?
- Did the docs, the contract and the flows follow the rename?

Report each finding with the file, the name and the rule in
docs/naming.md it breaks.
