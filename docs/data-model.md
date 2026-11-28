# Data model

The agreed design of the entities behind
[application.md](application.md). **The tables of Company, User, user
company role and Client exist**; each of the others is built with its
module, and this file is updated as that happens. Read it before
adding a model or a migration.

## Entities

| entity | key fields | notes |
|---|---|---|
| Company | name, read-only flag, deactivated flag, max users, max projects, max tasks per project, max storage | an empty limit means unlimited |
| User | company, name, e-mail (unique application-wide), password, locale, active flag, superadmin flag | the superadmin has no company |
| User company role | user, role | several rows per user: company admin, project creator, user |
| Client | company, name, contact person, e-mail, phone, note, active flag | |
| Project | company, client (optional), code, name, description, status, start date, due date, repository / staging / production / documentation links | code is unique per company; status includes archived |
| Project member | project, user, role | one row per user per project: manager, contributor, viewer |
| Task | project, number, title, description, type, priority, status, assignee, reporter, due date, estimate, reviewed at, reviewed by | number is per project (`LJ-42`); soft delete |
| Comment | task, author, body | soft delete |
| Attachment | task, uploader, file name, path, size | soft delete; size counts against the storage limit |
| Time entry | task, user, date, duration, type, billable flag, note | soft delete |
| Activity | task, user, what changed, when | task history, written automatically |

## Relations

```
Company ─┬─ Users ── company roles
         ├─ Clients
         └─ Projects ─┬─ Members (user + project role)
                      └─ Tasks ─┬─ Comments
                                ├─ Attachments
                                ├─ Time entries
                                └─ Activity
```

## Modelling decisions

- **ULID identifiers.** Every entity is identified by a ULID; ids are
  exposed in the API, so they must not be guessable or countable.
- **Tenant column everywhere.** Every table below Company carries
  `company_id` directly, so company isolation is one scope and not a
  chain of joins.
- **Fixed lists are PHP enums.** Roles, task status, task type,
  priority and time entry type live in code with translations, not in
  database tables. A company cannot change them.
- **Durations in minutes.** Estimates and time entries are stored as
  whole minutes and shown as hours.
- **One users table.** The superadmin is a user with the superadmin
  flag and no company: one login mechanism, one unique-e-mail rule.
- **Company roles through `spatie/laravel-permission`; the project
  role is an enum on the membership row.** Both are checked in
  the `*Authorization` classes.
- **Business states are flags, real deletes are soft deletes**
  ([application.md](application.md), "Deleting data").

## Adding a table

The reference is `clients`: its migration, `Client` and
`ClientEloquentBuilder`.

**Migration**

- File name `YYYY_MM_DD_NNNNNN_<what_it_does>.php`, the number
  continuing the sequence of that day.
- `ulid('id')->primary()`.
- Every table below Company: `foreignUlid('company_id')` constrained
  to `companies`, and an index that starts with `company_id` and
  continues with the column the list is ordered by.
- The four system fields: `timestamps()`, and `created_by` and
  `updated_by` as `char(26)`, not null, without foreign key and
  without index ("Built so far" explains why).
- A flag is `is_<state>` with a default; an optional value is
  nullable, never an empty string.
- A fixed list is stored as the enum's string value in a string
  column.
- Role rows are named literally in a migration, never through the
  enum.
- `down()` undoes `up()`.

**Model** (`app/<Module>/Model/`)

- Uses `HasUlids` and `HasAuthorColumns`, and names its builder with
  `#[UseEloquentBuilder]`.
- Holds casts and relations only. A date column is cast with
  `immutable_datetime` or `immutable_date`, a flag with `boolean`.
- No mass assignment: the repository sets each attribute by name.
- Carries the `@mixin IdeHelper<Model>` docblock ("IDE helper").

**Builder** (`<Thing>EloquentBuilder`, beside the model)

- Every condition and ordering used on the table is a named method
  (`whereCompany`, `whereActive`, `orderByName`); a repository never
  writes a raw `where` on a column.
- An ordering ends with `id`, so paging is stable.
- A text search escapes `%`, `_` and `\` in the searched value.

**After the migration**

- Run it with `docker compose exec app php artisan migrate`.
- Run `make project-ide-helper` and keep the result.
- Add the table to "Built so far" and move its row out of "Open until
  built" when a question there is answered.

## IDE helper

Every model carries a `@mixin IdeHelper<Model>` docblock; the mixin
classes live in the generated, committed `_ide_helper_models.php`.
After adding a model or running a new migration, run
`make project-ide-helper` and commit the result. The file is read from
the local database schema, so migrate first.

## Built so far

Tables `companies`, `users`, `clients`, Sanctum's
`personal_access_tokens` and the five `spatie/laravel-permission`
tables exist.

- `companies.registered_at` is the business date of the
  registration, set by `CompanyService::registerCompany()`; it is not
  `created_at`, which stays technical.
- **System fields: `created_at`, `updated_at`, `created_by`,
  `updated_by`.** Every table of ours has all four; package tables
  do not. They exist for logging and audit only and are never
  business data: no data class, repository interface, response, sort
  or rule reads them. A business date gets its own column
  (`registered_at`). They are a detail of this storage, filled by it:
  the timestamps by Eloquent, the two author columns by the
  `HasAuthorColumns` trait (`Common/Model/`), which every model of
  ours uses. The author comes from `AuthorContext`
  (`Common/Service/`): the system user by default, another user once
  an entry point names one. The API names the logged-in user where
  `#[AuthUser]` is resolved; a seeder, command or job acting for a
  user wraps its calls in `AuthorContext::runAs()`; a later zone sets
  it at its own entry. A caller that passes an `$authUser` to a
  service without naming the author gets the system user stamped.
  Both columns are not null. An author
  already set on a new row is kept, so an importer can name one.
- **The author columns are plain id columns: no foreign key, no
  index.** An audit trail must outlive the user it names, a
  constraint would block removing a user, and nothing queries by
  these columns.
- **A write that does not go through a model skips the stamping:** a
  bulk update through a query, or raw SQL. Such a write sets all four
  system columns itself.
- **The system user** is the row of `users` with `is_system` and the
  fixed id `00000000000000000000000001`, inserted by a migration.
  The id is deliberately not all zeros: an empty or truncated id
  written by mistake must not read as "the system did it". It
  has no company, cannot log in and is left out of every user list
  (`whereNotSystem()`).
- The permission tables use the package's own integer ids; only their
  `model_id` (the user) and the token's `tokenable_id` are ULIDs.
- The company roles of the `CompanyRole` enum are rows of `roles` with
  guard `sanctum`. A new case needs its own migration inserting the
  row; migrations name roles literally, never through the enum.
- A new user gets locale `en`; e-mails are stored trimmed and
  lower-cased. The locale is one of the `Locale` enum (`en`, `sk`),
  stored as its string value.

## Open until built

- The values of task priority and project status.
- Whether the storage limit counts soft-deleted attachments.
