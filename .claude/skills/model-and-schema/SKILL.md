---
name: model-and-schema
description: Adding or changing a table, a migration, an Eloquent model, its builder or its repository. Use before creating any model or migration, before adding a column, and before writing a query.
---

# Models and schema

The rules are [docs/data-model.md](../../../docs/data-model.md)
("Modelling decisions", "Adding a table", "Built so far") and
[docs/architecture.md](../../../docs/architecture.md) ("Module
pattern"). The reference is `clients`: its migration,
`app/Client/Model/` and `app/Client/Repository/`.

## New table checklist

1. **Migration:** ULID primary key; `company_id` for every table
   below Company; the four system fields (`timestamps()`, and
   `created_by` / `updated_by` as `char(26)`, not null, no foreign
   key, no index); an index starting with `company_id`.
2. **Model** in `Model/`: `HasUlids`, `HasAuthorColumns`,
   `#[UseEloquentBuilder]`, casts and relations only.
3. **Builder** beside the model: one named method per condition and
   ordering; an ordering ends with `id`.
4. **Data classes** in `Data/`: `<Thing>Data`, `<Thing>CreateData`,
   `<Thing>UpdateData`, `<Thing>ListCriteria`. No system field in any
   of them.
5. **Repository** with its interface, bound by `#[Bind]`: data
   classes in, data classes out, the model-to-data mapping inside.
   Every read and update takes the company id.
6. **Fixture** in `tests/Support/Fixture/`.
7. Run `docker compose exec app php artisan migrate`, then
   `make project-ide-helper`.
8. **Docs:** the entity row and "Built so far" in
   `docs/data-model.md`.

## Rules that are easy to break

- **System fields are log data only.** `created_at`, `updated_at`,
  `created_by`, `updated_by` are never read by a data class, a
  repository interface, a response, a sort or a rule, and get no
  cast. A business date gets its own column (`registered_at`).
- **Dates are `Carbon\CarbonImmutable`**, cast with
  `immutable_datetime` or `immutable_date`. Never the mutable Carbon,
  never Laravel's `Date` facade.
- **A model never leaves `Repository/`**, and a model is imported
  only by the repositories of its own module (`Auth/` reading `User`
  is the one exception).
- **A repository opens no transaction and calls no other
  repository.** The service wraps the steps in
  `TransactionRunnerInterface::run()`.
- **A write that skips the model skips the author stamping.** A bulk
  update through a query, or raw SQL, sets all four system columns
  itself.
- **A unique column needs its domain error at insert time too.** The
  service checks first; the repository still catches
  `UniqueConstraintViolationException` on the insert and throws the
  same domain exception (`UserRepository::create()`).
- **A limit is checked under a lock, and the lock comes first.**
  `CompanyRepository::lockLimits()` is the first database call of
  the transaction; a plain read before it makes the later count
  stale.
- **A repository grows by criteria, not by methods.** A new way of
  reading a list goes into the `*ListCriteria`; past about eight
  methods, look for a second stored thing to split off.
- **Roles are named literally in migrations**, never through the
  enum; a new `CompanyRole` case needs its own migration.

## Working with the local database

- Never run `make init` or `make reset`. The user runs them.
- A migration is run with `docker compose exec app php artisan
  migrate`. Changing or rolling back a migration that was already
  run changes local data: say so before doing it.
- The test database is `larajets_local_test`; `RefreshDatabase`
  keeps it migrated. Do not seed it.
- A freshly initialised local database has no demo users; the
  seeder is `docker compose exec app php artisan db:seed` and does
  nothing when they exist.
- The schema of the local database can be read with the Boost
  `database-schema` tool when the server is connected.
