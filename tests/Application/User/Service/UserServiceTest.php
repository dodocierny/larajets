<?php

declare(strict_types=1);

namespace Tests\Application\User\Service;

use App\Auth\Exception\PasswordTooShortException;
use App\Auth\Repository\AccessTokenRepositoryInterface;
use App\User\Data\UserCreateData;
use App\User\Data\UserUpdateData;
use App\User\Enum\CompanyRole;
use App\User\Exception\UserWithoutCompanyRoleException;
use App\User\Service\UserService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Fixture\AuthUserFixture;
use Tests\Support\Fixture\CompanyFixture;
use Tests\Support\Fixture\UserFixture;
use Tests\TestCase;

class UserServiceTest extends TestCase
{
    use RefreshDatabase;

    public function testAUserOfACompanyNeedsACompanyRole(): void
    {
        $company = CompanyFixture::create();
        $admin = UserFixture::companyUser($company, CompanyRole::CompanyAdmin);
        $user = UserFixture::companyUser($company, CompanyRole::User);
        $authUser = AuthUserFixture::of($admin, CompanyRole::CompanyAdmin);
        $service = $this->app->make(UserService::class);

        try {
            $service->createUser($authUser, new UserCreateData('Ada', 'ada@acme.test', 'secret-password'));
            self::fail('A user without a company role was created.');
        } catch (UserWithoutCompanyRoleException) {
            $this->assertDatabaseMissing('users', ['email' => 'ada@acme.test']);
        }

        try {
            $service->updateUser($authUser, $user->id, new UserUpdateData($user->name, true, []));
            self::fail('The last company role of a user was removed.');
        } catch (UserWithoutCompanyRoleException) {
            self::assertTrue($user->refresh()->hasRole(CompanyRole::User));
        }
    }

    public function testANewUserNeedsALongEnoughPassword(): void
    {
        $admin = UserFixture::companyUser(CompanyFixture::create(), CompanyRole::CompanyAdmin);

        try {
            $this->app->make(UserService::class)->createUser(
                AuthUserFixture::of($admin, CompanyRole::CompanyAdmin),
                new UserCreateData('Ada', 'ada@acme.test', 'short', [CompanyRole::User]),
            );
            self::fail('A short password was accepted.');
        } catch (PasswordTooShortException) {
            $this->assertDatabaseMissing('users', ['email' => 'ada@acme.test']);
        }
    }

    public function testAFailedTokenRevocationLeavesTheUserActive(): void
    {
        $company = CompanyFixture::create();
        $admin = UserFixture::companyUser($company, CompanyRole::CompanyAdmin);
        $user = UserFixture::companyUser($company, CompanyRole::User);

        $this->app->instance(AccessTokenRepositoryInterface::class, new class implements AccessTokenRepositoryInterface {
            public function issue(string $userId, string $deviceName, CarbonImmutable $expiresAt): string
            {
                throw new \RuntimeException('Token storage failed.');
            }

            public function revoke(string $userId, int $accessTokenId): void
            {
                throw new \RuntimeException('Token storage failed.');
            }

            public function revokeAllOfUser(string $userId, ?int $exceptAccessTokenId = null): void
            {
                throw new \RuntimeException('Token storage failed.');
            }
        });

        try {
            $this->app->make(UserService::class)->updateUser(
                AuthUserFixture::of($admin, CompanyRole::CompanyAdmin),
                $user->id,
                new UserUpdateData($user->name, false, [CompanyRole::User]),
            );
            self::fail('The update succeeded although the tokens were not revoked.');
        } catch (\RuntimeException) {
            $this->assertDatabaseHas('users', ['id' => $user->id, 'is_active' => true]);
        }
    }
}
