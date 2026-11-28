# Application

What Larajets does. This is the agreed functional scope of version 1;
read it before designing any feature. The entities behind it:
[data-model.md](data-model.md).

Larajets is a project management application for IT projects, used by
several independent companies at once. Each company keeps its own
users, clients, projects, tasks and tracked time.

## Companies and the superadmin

- The **superadmin** runs the application: registers companies,
  creates each company's first admin, sets company limits and states,
  and sees everything. There is no public sign-up.
- The **system user** stands for the application itself. It is
  recorded as the author of whatever happens without a logged-in
  user (console commands, queue jobs, migrations, the seeder). It has
  the superadmin's rights, cannot log in and is shown nowhere.
- A **company** is a closed space. Its users, clients, projects, tasks
  and time entries belong to it and are never visible to another
  company.
- Every company uses the same application. Roles, workflows and lists
  are fixed in code; a company cannot customise them.

## Users

- A user is identified by e-mail, which is unique across the whole
  application.
- A user belongs to exactly one company. The superadmin belongs to
  none.
- Only logged-in users use the application. There is no guest or
  client login.
- A user who leaves is deactivated, never deleted, so their tasks,
  comments and time entries stay in the history. Deactivating a user
  ends all their logins at once.
- A company admin creates the users of the company and changes their
  name, company roles and active flag. A user has at least one
  company role. The e-mail cannot be changed.
- A company admin cannot deactivate themselves or drop their own
  company admin role.
- Every user of a company sees the list of its users.
- A user changes their own language and password. Changing the
  password needs the current one and ends the user's logins on all
  other devices.

## Roles

Two layers, both fixed sets.

**Company roles** say what a user may do in the company. A user can
hold several.

| role | can do |
|---|---|
| Company admin | manage users and company settings; see and manage every project of the company |
| Project creator | create projects; becomes Project manager of each one created |
| User | nothing by default; works only in projects where they are a member |
| API doc viewer | read the API documentation at `/docs/`; nothing else. Without this role a user cannot see it, whatever other roles they hold |

A company admin assigns company roles to the users of their company.
The superadmin can assign them to any company user, and always sees
the API documentation.

**Project roles** say what a user may do in one project. They are set
in the project's member list, one role per user per project.

| project role | project settings and members | tasks | time | sees tracked time |
|---|---|---|---|---|
| Project manager | edit | create, edit all, assign, delete | track own, edit all | everyone's in the project |
| Contributor | no | create, edit, change status, comment | track own | own entries and task totals |
| Viewer | no | read and comment | no | totals only |

- A user who is not a member of a project cannot see it at all.
- A Company admin has full access to every project of the company
  without being a member.
- The same person can be Project manager in one project and
  Contributor in another.

## Clients

- A client is a simple record owned by the company: name, contact
  person, e-mail, phone, note, and an active flag.
- A project has one optional client. A project without a client is an
  internal project.
- The company admin and the project creator create and change
  clients. Every user of the company can read them.
- A client is never deleted; it is made inactive.

## Projects

- A project has a code that is unique in its company (for example
  `LJ`), a name, a description, a status, a start date and a due date.
- Projects are IT projects, so each carries links to its repository,
  staging, production and documentation.
- A finished project is archived, not deleted.

## Tasks

- A task belongs to one project and is numbered per project
  (`LJ-42`).
- It has a title, a description, a type (feature, bug, chore), a
  priority, a status, an assignee, a reporter, a due date and an
  estimate.
- **The workflow is fixed** and the same for every company:
  `To do → In progress → Review → Done`, plus `Cancelled`.
- A task carries comments, file attachments and an activity history of
  who changed what.
- Planning stays simple: a due date and a priority. There are no
  sprints and no milestones.

## Time tracking

- Time is entered by hand as an amount spent on a date. There is no
  timer.
- Time is tracked only on a task, never directly on a project. Project
  totals are computed from the tasks.
- Every entry has a type from a fixed list: coding, analysis, meeting,
  testing, review, other.
- Every entry has its own **billable** flag. It defaults to on in a
  project with a client and to off in an internal project; the person
  can change it per entry.
- Totals are shown per task (against the estimate), per project and
  per client, split into billable and non-billable, by type and by
  user. There are no hourly rates and no money amounts.

## Reviewed tasks

- A task has a **reviewed** flag with who set it and when. It is the
  manager's final sign-off and is separate from the `Review` workflow
  status, which is a step in the work.
- Only a Project manager or a Company admin can set or remove it, and
  only on a task whose status is `Done` or `Cancelled`.
- A reviewed task is closed for Contributors: they can no longer
  change the task, add time to it, or edit or delete their time
  entries on it. The Project manager and the Company admin still can.

## Company limits and states

- The superadmin sets limits per company: maximum users, maximum
  projects, maximum tasks per project, maximum attachment storage. An
  empty limit means unlimited.
- When a limit is reached, creating is refused with a clear message.
  Existing data is never touched.
- The user limit counts active users only; deactivated users stay in
  the history and do not use it up. Reactivating a user is checked
  against the limit like creating one.
- A **read-only** company can log in and see everything but cannot
  create or change anything. A user's own account is not company
  data: logging in and out, the own password and the own language
  still work.
- A **deactivated** company cannot log in, and the tokens its users
  already hold stop working at once.

## Deleting data

Nothing is ever physically removed.

- A business state is a flag: company deactivated, user deactivated,
  client inactive, project archived.
- Where a user may really delete something (a task, a comment, a time
  entry, an attachment), it is soft-deleted: hidden, but kept in the
  database.

## Languages

The interface is available in Slovak and English, chosen per user.
Content that users type is not translated.

## Interfaces

- Version 1 is a REST API for external clients under `/api/v1`. A
  caller authenticates with a token that belongs to one user and acts
  with exactly that user's company and roles.
- **The API is for companies only.** It has no superadmin endpoint
  and its responses never carry superadmin-only data (whether a user
  is a superadmin, whether a company is deactivated, another
  company's id).
- **The admin zone** is where the superadmin works: registering
  companies, changing any user's roles, limits and states. It comes
  later as a separate server-rendered interface in this application,
  with its own controllers calling the same services as the API. Its
  technology is open; a CRUD generator in the style of Filament is
  not wanted. Until it exists, the superadmin's service methods are reached
  only by the demo seeder and the tests.

## Not in version 1

Milestones and sprints, a start/stop timer, hourly rates and
invoicing, e-mail or in-app notifications, Git integration, client
logins, named subscription plans.
