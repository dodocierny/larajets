# Data model

The agreed design of the entities behind
[application.md](application.md). **None of these tables exists yet**;
each is built with its module, and this file is updated as that
happens. Read it before adding a model or a migration.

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
  policies.
- **Business states are flags, real deletes are soft deletes**
  ([application.md](application.md), "Deleting data").

## Open until built

- The values of task priority and project status.
- Whether the storage limit counts soft-deleted attachments.
