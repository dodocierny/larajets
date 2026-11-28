# Testing

Read before writing, moving or changing a test. PHPUnit is the
contract of the code; the `.http` flows are living documentation and
prove nothing ([local-environment.md](local-environment.md)).

## Placement

- **A test class follows the class it tests in name and namespace:**
  `App\Api\V1\Client\Controller\ClientController` is tested by
  `Tests\Application\Api\V1\Client\Controller\ClientControllerTest`
  (or `Tests\Unit\…`). One test class per tested class: tests of two
  controllers never share a file. A class that is renamed or moved
  takes its test with it.
- **`tests/Unit/`:** the test extends PHPUnit's `TestCase` and boots
  nothing. For a class that needs neither the container nor the
  database (`ApiResponseTest`).
- **`tests/Application/`:** the test extends `Tests\TestCase`, boots
  the application and, when it touches the database, uses
  `RefreshDatabase` on `larajets_local_test`.
- **`tests/Support/Fixture/`:** the fixture classes. Nothing else
  lives in `tests/Support/` yet.

## What is tested where

| tested class | proves | example |
|---|---|---|
| controller | the endpoint through HTTP: the happy path, who may and who may not, validation, another company's record is not found, a read-only company cannot write, no token is refused | `ClientControllerTest` |
| service | a use case without an endpoint; a rule that must hold without the API in front; that steps are atomic | `CompanyServiceTest`, `UserServiceTest` |
| repository | behaviour of the storage itself that no service path reaches | `UserRepositoryTest` (a duplicate at insert time), `AuthUserRepositoryTest` |
| model trait, shared service | its own behaviour | `HasAuthorColumnsTest`, `AuthorContextTest` |
| CLI | exit code and effect of the command | `SuperadminCreateCliTest` |

- A rule is tested at the lowest class that owns it, and once. The
  controller test proves the endpoint answers the rule's error; the
  service test proves the rule itself when the request would catch
  the input first.
- **Every response of a named `api.v1.*` route is validated against
  `docs/api/openapi.yaml`** by `Tests\TestCase::call()`. An endpoint,
  status or field missing from the contract fails the test that
  produced it; no test asserts the envelope by hand.

## Building the data

- Rows are built with the fixture classes: `CompanyFixture::create()`,
  `UserFixture::companyUser($company, CompanyRole::CompanyAdmin)`,
  `UserFixture::superadmin()`, `UserFixture::create(...)` for the
  unusual case, `ClientFixture::create($company, 'Globex')`. There
  are no Eloquent factories. A new model gets a fixture class with
  the same shape: static methods, sensible defaults, named arguments
  for what a test varies.
- A state the fixture has no argument for is set on the returned
  model and saved (`$company->is_readonly = true`), before the first
  request of the test.
- **The auth user of an HTTP test** is set with
  `Sanctum::actingAs($user)`. A test about tokens themselves creates
  a real one (`$user->createToken('device')->plainTextToken`,
  `withToken()`) and calls `$this->app->make('auth')->forgetGuards()`
  between two requests that must authenticate afresh.
- **The auth user of a service test** is
  `AuthUserFixture::of($user, CompanyRole::CompanyAdmin)`.
- Time is fixed with `$this->travelTo('2026-03-01 08:00:00')`.

## Writing the test

- A test method is a sentence about behaviour:
  `testCompanyAdminCreatesAClient`,
  `testClientOfAnotherCompanyIsNotFound`,
  `testAFailedAdminLeavesNoCompany`.
- An HTTP test asserts the status, the facts of the body that matter
  (`assertJsonPath`), the error code of a refusal
  (`error.code`), and the database when the endpoint writes
  (`assertDatabaseHas`, `assertDatabaseMissing`).
- A field that must not be exposed is asserted absent
  (`assertJsonMissingPath('data.companyId')`).
- A refused service call is written as `try` / `self::fail(...)` /
  `catch`, with the proof that nothing changed inside the `catch`:

  ```php
  try {
      $service->createUser($authUser, $data);
      self::fail('A user without a company role was created.');
  } catch (UserWithoutCompanyRoleException) {
      $this->assertDatabaseMissing('users', ['email' => 'ada@acme.test']);
  }
  ```

- **An atomic use case gets a rollback test:** make the later step
  fail and assert the earlier step left nothing. Two ways are in use:
  remove what the later step needs (delete a role row, then
  `forgetCachedPermissions()`), or bind a failing implementation of
  the later step's interface with `$this->app->instance(...)` (an
  anonymous class that throws). Such a test must fail when the
  transaction is taken away; check that once when writing it.
- A test double is an anonymous class implementing the interface, or
  `self::createStub()`. An expectation-less `createMock()` is a
  notice, and a notice fails the run.

## What the run enforces

- PHPUnit runs strict: a warning, notice, deprecation, risky or
  incomplete test fails the run. The gate needs plain
  `OK (N tests, N assertions)`.
- The suite runs in one process on one test database; never run two
  PHPUnit processes at once ([tech-stack.md](tech-stack.md)).
- One class or method: `make project-tests FILTER=ClientControllerTest`.

## What PHPUnit cannot prove here

- **Two requests at the same moment.** The suite has one database
  connection, so a row lock or a lost update is not testable in it.
  Such a mechanism is proven once by hand with two connections, and
  the rule that makes it safe is written in
  [architecture.md](architecture.md) ("Company limits": lock before
  reading).
- **Coverage.** There is no coverage run until Xdebug supports PHP
  8.6.
