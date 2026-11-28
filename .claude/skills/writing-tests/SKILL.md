---
name: writing-tests
description: Writing, moving or changing PHPUnit tests: where a test goes, which fixtures to use, how to prove a refusal or a rollback. Use before writing any test and when a class is renamed or moved.
---

# Writing tests

The rules are [docs/testing.md](../../../docs/testing.md). This skill
is the order of decisions and the tests that turned out to prove
nothing.

## Decide before writing

1. **Which class owns the behaviour?** The test class has that
   class's name and namespace, under `tests/Application/` or
   `tests/Unit/`. One test class per tested class.
2. **Through HTTP or by calling the service?** Through HTTP when an
   endpoint exists and the behaviour is the endpoint's. By the
   service when there is no endpoint, or when the request would
   reject the input before the rule under test is reached.
3. **What must be true afterwards?** Name the row that must exist or
   must not exist. A test that asserts only the status proves half.

## For every company endpoint

Cover, in the controller's test class:

- the role that may, with the response facts and the stored row;
- a role that may not: `403`;
- a record of another company: `404`, never `403`;
- invalid input: `422` with the violated field;
- for a write, a read-only company: `403 COMPANY_READONLY`, nothing
  stored, while the read endpoints still answer;
- no token: `401`;
- a field that must stay internal: asserted absent.

The contract check runs by itself on every `api.v1.*` response; do
not assert the envelope.

## For every service rule

- The refusal: `try` / `self::fail('…')` / `catch`, with the
  database proof inside the `catch`.
- More than one write: a rollback test. Make the later step fail,
  assert the earlier one left nothing, and check once that the test
  fails when the transaction is removed.

## Use what exists

- `CompanyFixture`, `UserFixture`, `ClientFixture`, `AuthUserFixture`.
  A new model gets a fixture class of the same shape; never an
  Eloquent factory.
- `Sanctum::actingAs($user)` for HTTP tests; `AuthUserFixture::of()`
  for service tests.
- An anonymous class or `self::createStub()` as a double.

## Tests that proved nothing, and other traps

- **A rollback test that passes without a transaction** proves
  nothing. Take the transaction away once and watch the test go
  red. Where the later step cannot be made to fail honestly, say
  that the use case has no rollback test.
- **State set after the first request is not seen.**
  `Sanctum::actingAs` keeps the user object for the whole test, with
  its loaded company: a company made read-only after the first call
  still accepts the next write. Set
  `is_readonly`, `is_deactivated` or a limit before acting, or call
  `$this->app->make('auth')->forgetGuards()` and authenticate again
  with a real token.
- **The author context outlives a request inside one test.** After
  an authenticated call, a fixture created directly is stamped with
  that user. A test about authors names the author itself
  (`AuthorContext::actAs()` / `runAs()`).
- **Role caching.** After deleting a role row in a test, call
  `forgetCachedPermissions()` on the `PermissionRegistrar`.
- **`createMock()` without an expectation** is a PHPUnit notice, and
  a notice fails the run.
- **A helper named like a framework method** (`query()`) clashes
  with the base test case. Give helpers specific names (`listQuery()`).
- **Mixed JSON access** (`$response->getData(true)['error']`) fails
  PHPStan level 9. Assert with `assertJsonPath` or on the content
  string.
- **Concurrency is not testable in this suite** (one connection).
  Prove a lock by hand with two connections and write the rule down.

## Running

- `make project-tests FILTER=ClientControllerTest` for one class or
  method; the gate (`qa-gate` skill) before reporting done.
- One PHPUnit process at a time: every run shares the test database.
