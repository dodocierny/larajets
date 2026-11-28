<?php

declare(strict_types=1);

namespace Tests\Application\Api\V1\Auth\Controller;

use App\User\Enum\CompanyRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Support\Fixture\CompanyFixture;
use Tests\Support\Fixture\UserFixture;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function testLoginAnswersATokenAndTheUser(): void
    {
        $company = CompanyFixture::create();
        $user = UserFixture::create($company->id, [CompanyRole::CompanyAdmin], email: 'admin@example.test');

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => ' Admin@Example.test ',
            'password' => UserFixture::PASSWORD,
        ]);

        $response->assertOk();
        $response->assertJsonPath('metadata.status', 'ok');
        $response->assertJsonPath('data.user', [
            'id' => $user->id,
            'name' => $user->name,
            'email' => 'admin@example.test',
            'locale' => 'en',
            'isActive' => true,
            'companyRoles' => ['company-admin'],
        ]);
        self::assertIsString($response->json('data.token'));
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function testLoginRejectsAWrongPassword(): void
    {
        UserFixture::create(null, [], isSuperadmin: true, email: 'root@example.test');

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'root@example.test',
            'password' => 'not-the-password',
        ]);

        $response->assertUnauthorized();
        $response->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
    }

    public function testLoginRejectsAnUnknownEmailTheSameWay(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'nobody@example.test',
            'password' => UserFixture::PASSWORD,
        ]);

        $response->assertUnauthorized();
        $response->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
    }

    public function testTheSystemUserCannotLogIn(): void
    {
        $this->assertDatabaseHas('users', ['email' => 'system@larajets.internal', 'is_system' => true]);
        DB::table('users')->where('is_system', true)->update(['password' => Hash::make(UserFixture::PASSWORD)]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'system@larajets.internal',
            'password' => UserFixture::PASSWORD,
        ]);

        $response->assertUnauthorized();
        $response->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
    }

    public function testLoginRejectsADeactivatedUser(): void
    {
        UserFixture::create(null, [], isActive: false, email: 'gone@example.test');

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'gone@example.test',
            'password' => UserFixture::PASSWORD,
        ]);

        $response->assertForbidden();
        $response->assertJsonPath('error.code', 'USER_INACTIVE');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function testLoginValidatesTheBody(): void
    {
        $response = $this->postJson('/api/v1/auth/login', ['email' => 'not-an-email']);

        $response->assertUnprocessable();
        $response->assertJsonPath('error.code', 'VALIDATION_FAILED');
        self::assertEqualsCanonicalizing(
            ['email', 'password'],
            array_unique(array_column((array) $response->json('error.violations'), 'field')),
        );
    }

    public function testTokenReadsTheCurrentUserUntilLogout(): void
    {
        UserFixture::create(null, [], isSuperadmin: true, email: 'root@example.test');
        $token = $this->postJson('/api/v1/auth/login', [
            'email' => 'root@example.test',
            'password' => UserFixture::PASSWORD,
        ])->json('data.token');
        self::assertIsString($token);

        $me = $this->withToken($token)->getJson('/api/v1/auth/me');
        $me->assertOk();
        $me->assertJsonPath('data.user.email', 'root@example.test');
        $me->assertJsonMissingPath('data.user.isSuperadmin');
        $me->assertJsonMissingPath('data.user.companyId');
        $me->assertJsonPath('data.company', null);

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app->make('auth')->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function testTokenExpiresAfterADayAndIsPrunedAtTheNextLogin(): void
    {
        UserFixture::create(null, [], isSuperadmin: true, email: 'root@example.test');
        $credentials = ['email' => 'root@example.test', 'password' => UserFixture::PASSWORD];
        $this->travelTo('2026-03-01 08:00:00');

        $login = $this->postJson('/api/v1/auth/login', $credentials);
        $login->assertJsonPath('data.expiresAt', '2026-03-02T08:00:00+00:00');
        $token = $login->json('data.token');
        self::assertIsString($token);

        $this->travelTo('2026-03-02 07:59:00');
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();

        $this->travelTo('2026-03-02 08:01:00');
        $this->app->make('auth')->forgetGuards();
        $expired = $this->withToken($token)->getJson('/api/v1/auth/me');
        $expired->assertUnauthorized();
        $expired->assertJsonPath('error.code', 'UNAUTHENTICATED');

        $this->app->make('auth')->forgetGuards();
        $this->postJson('/api/v1/auth/login', $credentials)->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function testViolationsFollowAcceptLanguageBeforeLogin(): void
    {
        $response = $this->postJson('/api/v1/auth/login', ['email' => 'nope'], ['Accept-Language' => 'sk-SK,sk;q=0.9']);

        $response->assertUnprocessable();
        $response->assertJsonFragment(['field' => 'email', 'message' => 'Musí byť platná e-mailová adresa.']);
    }

    public function testLoginRejectsAUserOfADeactivatedCompany(): void
    {
        $company = CompanyFixture::create();
        $company->is_deactivated = true;
        $company->save();
        $user = UserFixture::companyUser($company, CompanyRole::User);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => UserFixture::PASSWORD,
        ]);

        $response->assertForbidden();
        $response->assertJsonPath('error.code', 'COMPANY_DEACTIVATED');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
