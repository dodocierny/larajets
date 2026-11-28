<?php

declare(strict_types=1);

namespace Tests\Application\Api\V1\Auth\Controller;

use App\User\Enum\CompanyRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\Fixture\CompanyFixture;
use Tests\Support\Fixture\UserFixture;
use Tests\TestCase;

class CurrentUserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function testCurrentUserNeedsAToken(): void
    {
        $response = $this->getJson('/api/v1/auth/me');

        $response->assertUnauthorized();
        $response->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function testCurrentUserCarriesTheCompany(): void
    {
        $company = CompanyFixture::create('Acme');
        Sanctum::actingAs(UserFixture::companyUser($company, CompanyRole::User));

        $response = $this->getJson('/api/v1/auth/me');

        $response->assertOk();
        $response->assertJsonPath('data.company', [
            'id' => $company->id,
            'name' => 'Acme',
            'isReadonly' => false,
        ]);
    }

    public function testUserChangesTheirLocale(): void
    {
        $user = UserFixture::superadmin();
        Sanctum::actingAs($user);

        $response = $this->putJson('/api/v1/auth/me/locale', ['locale' => 'sk']);

        $response->assertOk();
        $response->assertJsonPath('data.locale', 'sk');
        $this->assertDatabaseHas('users', ['id' => $user->id, 'locale' => 'sk']);
    }

    public function testUnknownLocaleFailsValidation(): void
    {
        Sanctum::actingAs(UserFixture::superadmin());

        $response = $this->putJson('/api/v1/auth/me/locale', ['locale' => 'de']);

        $response->assertUnprocessable();
        $response->assertJsonPath('error.violations', [
            ['field' => 'locale', 'message' => 'The selected value is not allowed.'],
        ]);
    }

    public function testViolationsFollowTheLocaleOfTheUser(): void
    {
        $user = UserFixture::superadmin();
        $user->locale = 'sk';
        $user->save();
        Sanctum::actingAs($user);

        $response = $this->putJson('/api/v1/auth/me/locale', []);

        $response->assertUnprocessable();
        $response->assertJsonPath('error.violations.0.message', 'Táto hodnota je povinná.');
    }

    public function testPasswordChangeKeepsOnlyTheCurrentToken(): void
    {
        $user = UserFixture::create(null, [], isSuperadmin: true, email: 'root@example.test');
        $user->createToken('other-device');
        $token = $this->postJson('/api/v1/auth/login', [
            'email' => 'root@example.test',
            'password' => UserFixture::PASSWORD,
        ])->json('data.token');
        self::assertIsString($token);

        $response = $this->withToken($token)->putJson('/api/v1/auth/me/password', [
            'currentPassword' => UserFixture::PASSWORD,
            'newPassword' => 'another-password',
        ]);

        $response->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->app->make('auth')->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();

        $this->app->make('auth')->forgetGuards();
        $this->postJson('/api/v1/auth/login', [
            'email' => 'root@example.test',
            'password' => 'another-password',
        ])->assertOk();
    }

    public function testPasswordChangeNeedsTheCurrentPassword(): void
    {
        Sanctum::actingAs(UserFixture::superadmin());

        $response = $this->putJson('/api/v1/auth/me/password', [
            'currentPassword' => 'not-the-password',
            'newPassword' => 'another-password',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonPath('error.code', 'VALIDATION_FAILED');
        $response->assertJsonPath('error.violations', [
            ['field' => 'currentPassword', 'message' => 'The current password is wrong.'],
        ]);
    }

    public function testAUserOfAReadonlyCompanyStillChangesTheirOwnLocale(): void
    {
        $company = CompanyFixture::create();
        $company->is_readonly = true;
        $company->save();
        $user = UserFixture::companyUser($company, CompanyRole::User);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.company.isReadonly', true);
        $this->putJson('/api/v1/auth/me/locale', ['locale' => 'sk'])->assertOk();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'locale' => 'sk']);
    }
}
