<?php

declare(strict_types=1);

namespace Tests\Application\Auth\Service;

use App\Auth\Exception\PasswordTooShortException;
use App\Auth\Repository\AccessTokenRepositoryInterface;
use App\Auth\Service\CurrentUserService;
use App\User\Enum\CompanyRole;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Support\Fixture\AuthUserFixture;
use Tests\Support\Fixture\CompanyFixture;
use Tests\Support\Fixture\UserFixture;
use Tests\TestCase;

class CurrentUserServiceTest extends TestCase
{
    use RefreshDatabase;

    public function testANewPasswordMustBeLongEnough(): void
    {
        $user = UserFixture::companyUser(CompanyFixture::create(), CompanyRole::User);

        try {
            $this->app->make(CurrentUserService::class)->changePassword(
                AuthUserFixture::of($user, CompanyRole::User),
                UserFixture::PASSWORD,
                'short',
            );
            self::fail('A short password was accepted.');
        } catch (PasswordTooShortException) {
            self::assertTrue(Hash::check(UserFixture::PASSWORD, (string) $user->refresh()->password));
        }
    }

    public function testAFailedTokenRevocationKeepsTheOldPassword(): void
    {
        $user = UserFixture::companyUser(CompanyFixture::create(), CompanyRole::User);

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
            $this->app->make(CurrentUserService::class)->changePassword(
                AuthUserFixture::of($user, CompanyRole::User),
                UserFixture::PASSWORD,
                'another-password',
            );
            self::fail('The password changed although the other tokens were not revoked.');
        } catch (\RuntimeException) {
            self::assertTrue(Hash::check(UserFixture::PASSWORD, (string) $user->refresh()->password));
        }
    }
}
