<?php

declare(strict_types=1);

namespace Tests\Application\User\Service;

use App\Common\Exception\AccessDeniedException;
use App\User\Data\UserData;
use App\User\Data\UserListCriteria;
use App\User\Enum\CompanyRole;
use App\User\Enum\UserSort;
use App\User\Exception\UserNotFoundException;
use App\User\Exception\UserWithoutCompanyRoleException;
use App\User\Service\UserAdminService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Fixture\AuthUserFixture;
use Tests\Support\Fixture\CompanyFixture;
use Tests\Support\Fixture\UserFixture;
use Tests\TestCase;

class UserAdminServiceTest extends TestCase
{
    use RefreshDatabase;

    public function testSuperadminListsTheUsersOfAllCompanies(): void
    {
        $acme = CompanyFixture::create('Acme');
        UserFixture::create($acme->id, [CompanyRole::User], email: 'b@acme.test');
        UserFixture::create(CompanyFixture::create('Other')->id, [CompanyRole::User], email: 'c@other.test');
        $authUser = AuthUserFixture::of(UserFixture::create(null, [], isSuperadmin: true, email: 'a@root.test'));
        $byEmail = new UserListCriteria(sort: UserSort::Email);

        $all = $this->service()->listAllUsers($authUser, $byEmail);
        self::assertSame(['a@root.test', 'b@acme.test', 'c@other.test'], $this->emails($all->items));
        self::assertSame(3, $all->total);

        $inAcme = $this->service()->listAllUsers($authUser, $byEmail, $acme->id);
        self::assertSame(['b@acme.test'], $this->emails($inAcme->items));

        $found = $this->service()->listAllUsers($authUser, new UserListCriteria(search: 'other'));
        self::assertSame(['c@other.test'], $this->emails($found->items));
    }

    public function testCompanyAdminMayNotListAllUsers(): void
    {
        $admin = UserFixture::companyUser(CompanyFixture::create(), CompanyRole::CompanyAdmin);

        $this->expectException(AccessDeniedException::class);

        $this->service()->listAllUsers(AuthUserFixture::of($admin, CompanyRole::CompanyAdmin), new UserListCriteria());
    }

    public function testSuperadminChangesTheCompanyRolesOfAnyCompanyUser(): void
    {
        $user = UserFixture::companyUser(CompanyFixture::create(), CompanyRole::User);

        $updated = $this->service()->changeCompanyRoles(
            AuthUserFixture::of(UserFixture::superadmin()),
            $user->id,
            [CompanyRole::User, CompanyRole::ApiDocViewer],
        );

        self::assertSame([CompanyRole::User, CompanyRole::ApiDocViewer], $updated->companyRoles);
    }

    public function testAUserWithoutACompanyHasNoCompanyRolesToChange(): void
    {
        $superadmin = UserFixture::superadmin();

        $this->expectException(UserNotFoundException::class);

        $this->service()->changeCompanyRoles(AuthUserFixture::of($superadmin), $superadmin->id, [CompanyRole::User]);
    }

    public function testCompanyAdminMayNotChangeRolesAsASuperadmin(): void
    {
        $company = CompanyFixture::create();
        $user = UserFixture::companyUser($company, CompanyRole::User);
        $admin = UserFixture::companyUser($company, CompanyRole::CompanyAdmin);

        $this->expectException(AccessDeniedException::class);

        $this->service()->changeCompanyRoles(
            AuthUserFixture::of($admin, CompanyRole::CompanyAdmin),
            $user->id,
            [CompanyRole::ApiDocViewer],
        );
    }

    public function testACompanyUserKeepsAtLeastOneCompanyRole(): void
    {
        $user = UserFixture::companyUser(CompanyFixture::create(), CompanyRole::User);

        try {
            $this->service()->changeCompanyRoles(AuthUserFixture::of(UserFixture::superadmin()), $user->id, []);
            self::fail('The last company role of a user was removed.');
        } catch (UserWithoutCompanyRoleException) {
            self::assertTrue($user->refresh()->hasRole(CompanyRole::User));
        }
    }

    private function service(): UserAdminService
    {
        return $this->app->make(UserAdminService::class);
    }

    /**
     * @param list<UserData> $users
     *
     * @return list<string>
     */
    private function emails(array $users): array
    {
        return array_map(static fn (UserData $user): string => $user->email, $users);
    }
}
