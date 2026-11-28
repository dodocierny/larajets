# Frontend (company app)

Read before creating or changing anything under `frontend/`.

**Status: plan. Nothing is built yet.** The review of the backend
pattern (`Client`), which the frontend waited for, finished on
2026-11-28. Sections marked "Open" need a
decision before or during the first slice.

## What it is

- A standalone Vue 3 single-page application for company users
  (company admin, project creator, user). It lives in `frontend/` in
  this repository.
- It talks **only** to the REST API under `/api/v1`. It shares no PHP
  code, no session and no Blade view with the backend. Whatever the
  frontend needs and the API cannot answer is an API gap, fixed in the
  API.
- The superadmin's admin zone is **not** part of it and does not use
  the API ([application.md](application.md), "Interfaces").
- Look and feel: clean, modern, Tailwind; no elaborate design system.
  Slovak and English, switched per user.

## Stack

Versions are the newest published on 2026-11-28; pin exact versions in
`package.json` when the app is created.

| concern | choice | version |
|---|---|---|
| Runtime (dev and build only) | Node LTS, in a container | 26.13 |
| Framework | Vue, `<script setup>` single-file components | 3.5 |
| Language | TypeScript, strict | 7.0 |
| Build and dev server | Vite | 8.4 |
| Styling | Tailwind CSS through `@tailwindcss/vite` | 4.3 |
| Routing | Vue Router | 5.5 |
| Session state | Pinia | 4.1 |
| Server state (lists, detail, cache) | TanStack Query for Vue | 5.108 |
| Translations | vue-i18n | 11.4 |
| Accessible primitives (dialog, menu, select) | Reka UI, styled with Tailwind | 2.12 |
| Unit and component tests | Vitest + Vue Test Utils | 5.1 / 2.6 |
| Type check | vue-tsc | 3.3 |
| Lint and format | ESLint + eslint-plugin-vue, Prettier | 10.16 / 3.10 |

Why these and not others:

- **TanStack Query, not Pinia, for API data.** Lists with filters,
  paging and refresh after a write are the bulk of this app; a query
  cache solves loading state, refetch and invalidation once. Pinia
  holds only what is truly client state: the session and UI
  preferences.
- **Reka UI + own Tailwind components, not a full component kit.**
  A kit (PrimeVue, Vuetify) brings its own look and fights Tailwind.
  Headless primitives give correct keyboard and focus behaviour; the
  styling stays ours and small.
- **No server-side rendering.** The app is behind a login; there is
  nothing to index.

Known risk: TypeScript 7 is the new native compiler. Whether vue-tsc
3.3 and the ESLint TypeScript parser run on it is **not verified**. If
they do not, pin TypeScript 6 and record the gap in
[tech-stack.md](tech-stack.md), like the PHP 8.6 gaps.

## How it runs

- **Local:** a `node` service in `compose.yaml` runs the Vite dev
  server on the next free port of the block (10206). Vite proxies
  `/api` to the `nginx` service, so the browser sees one origin and no
  CORS setup is needed. Node never runs on the host, the same rule as
  PHP.
- **Production:** `vite build` produces static files in
  `frontend/dist`. The web server serves them at `/` and passes `/api`
  to Laravel: one origin, no Node in production.
- Make targets follow the existing naming: `frontend-install`,
  `frontend-dev`, `frontend-build`.

## Folder layout

The same idea as the backend: flat feature modules, concern folders
inside, shared code in `common/`.

```text
frontend/
  src/
    app/                 bootstrap: main.ts, router, query client, i18n setup
    common/
      api/               the one HTTP client, envelope types, ApiError
      components/        buttons, inputs, table, pagination, dialog
      composables/
      layout/            application shell: sidebar, top bar, user menu
    modules/
      auth/              login page, session store, route guard
      client/
        api/             typed calls: listClients, getClient, createClient, updateClient
        composables/     useClientList, useClientForm (queries and mutations)
        components/
        pages/           ClientListPage, ClientFormPage
        locales/         en.json, sk.json
        types.ts         Client, ClientListCriteria
```

Rules:

- A component never calls `fetch`. It uses a composable; the
  composable uses the module's `api/` functions; those use the one
  client in `common/api`.
- A module imports from `common/` and from its own folder. It imports
  another module only through that module's `api/` or `types.ts`.
- Every visible string comes from a locale file. No literal text in
  templates.

## Talking to the API

One client in `common/api` owns the whole contract
([api.md](api.md)):

- It adds the `Authorization: Bearer` header and `Accept:
  application/json`.
- It unwraps the envelope: on success a call resolves to `data` (and
  `metadata.pagination` for a list); on failure it throws an
  `ApiError` carrying `code`, `message`, `violations` and the HTTP
  status.
- `401 UNAUTHENTICATED` clears the session and sends the user to the
  login page. `403` and `404` are shown by the page. `429` on login
  shows a "try again later" message.
- A form maps `violations` to its inputs by `field`; a violation
  without a field is shown above the form.
- The user-facing text for an error comes from the frontend's own
  translation of `error.code`, not from `error.message`, which is
  English and written for developers.

Types of requests and responses are written by hand per module for the
first slice (see "Decided").

## Authentication

Planned for the first slice: the Bearer token the API already issues.

- Login stores the token and the user from `POST /auth/login`; the
  application start calls `GET /auth/me` to confirm the token still
  works.
- Logout calls `POST /auth/logout`, then clears the session.
- Route guard: every route except login needs a session. Menu items
  and buttons are shown by the user's `companyRoles`; the API stays
  the authority and may still answer 403.

See "Open": where the token is kept.

## What the API still misses for the frontend

The gaps found by walking the first screens were closed on
2026-11-28 (company in `GET /auth/me`, own locale and password,
translated violations, `true`/`false` query booleans, list sorting,
user management, a 24-hour token lifetime). Open:

| gap | why the frontend needs it |
|---|---|
| Password reset of another user by a company admin | a user who forgot the password has no way back in |

## Testing

Decided: the frontend is tested separately from the backend and, in
the first phases, by hand. Automated tests (type check, lint, Vitest,
later browser tests) are added when the app has settled; the tooling
rows in the stack table are the candidates. The frontend is not part
of `make project-code-review`.

The `.http` flows stay the check of the API itself.

## First slice

Enough to prove the stack and the API contract end to end:

1. Tooling: `frontend/` scaffold, `node` service, Make targets, gate.
2. Application shell: layout, navigation, language switch, user menu
   with logout.
3. Login page with error handling (wrong password, deactivated user or
   company, throttling).
4. Clients: list with search, active filter and paging; create and
   edit form with validation errors; retire and reactivate.

After the slice: review it the way the backend pilot was reviewed,
write the frontend pattern rules into this file, then continue feature
by feature alongside the API (projects, tasks, time tracking).

## Decided

- **Authentication is the Bearer token for every API client.** The
  Vue app is one client among several and logs in exactly like the
  others; there is no cookie mode. The later admin zone may
  authenticate differently, it is not an API client.
- **Dark mode from the start.** Every component is written with its
  light and dark variant as it is built, using Tailwind's `dark:`
  variants; the choice follows the system setting and can be
  overridden by the user.
- **Types of requests and responses are hand-written** in the Vue app,
  following the API contract in `docs/api/openapi.yaml`.
- **A token lives 24 hours.** On `401 UNAUTHENTICATED` the app clears
  the session and shows the login page.

## Open

1. **Where the token is kept in the browser:** `localStorage`
   (survives a browser restart, readable by any injected script) or
   `sessionStorage` (ends with the tab).
2. **Permissions in responses.** The API decides every permission,
   and many depend on data (a manager may edit an open project, not a
   closed one). The frontend never re-implements such a rule: it must
   learn from the API what the current user may do with a record, so
   it can hide or disable an action. The shape of that information is
   decided with the project API.
