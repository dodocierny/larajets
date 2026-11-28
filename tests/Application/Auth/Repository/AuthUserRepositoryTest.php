<?php

declare(strict_types=1);

namespace Tests\Application\Auth\Repository;

use App\User\Enum\CompanyRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Fixture\CompanyFixture;
use Tests\Support\Fixture\UserFixture;
use Tests\TestCase;

class AuthUserRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function testATokenOfAnInactiveUserIsRefused(): void
    {
        $user = UserFixture::companyUser(CompanyFixture::create(), CompanyRole::User);
        $token = $user->createToken('device')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();

        $user->is_active = false;
        $user->save();
        $this->app->make('auth')->forgetGuards();

        $response = $this->withToken($token)->getJson('/api/v1/auth/me');

        $response->assertUnauthorized();
        $response->assertJsonPath('error.code', 'UNAUTHENTICATED');
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function testATokenIsRefusedOnceTheCompanyIsDeactivated(): void
    {
        $company = CompanyFixture::create();
        $token = UserFixture::companyUser($company, CompanyRole::User)->createToken('device')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();

        $company->is_deactivated = true;
        $company->save();
        $this->app->make('auth')->forgetGuards();

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }
}
