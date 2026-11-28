<?php

declare(strict_types=1);

namespace Tests\Application\Company\Service;

use App\Common\Exception\AccessDeniedException;
use App\Company\Data\CompanyRegisterData;
use App\Company\Service\CompanyService;
use App\User\Enum\CompanyRole;
use App\User\Exception\UserEmailTakenException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Exceptions\RoleDoesNotExist;
use Spatie\Permission\PermissionRegistrar;
use Tests\Support\Fixture\AuthUserFixture;
use Tests\Support\Fixture\CompanyFixture;
use Tests\Support\Fixture\UserFixture;
use Tests\TestCase;

class CompanyServiceTest extends TestCase
{
    use RefreshDatabase;

    public function testSuperadminRegistersACompanyWithItsFirstAdmin(): void
    {
        $this->travelTo('2026-03-01 08:00:00');

        $registration = $this->service()->registerCompany(AuthUserFixture::of(UserFixture::superadmin()), $this->data());

        self::assertSame('Acme', $registration->company->name);
        self::assertSame('2026-03-01T08:00:00+00:00', $registration->company->registeredAt->toAtomString());
        self::assertFalse($registration->company->isReadonly);
        self::assertSame($registration->company->id, $registration->admin->companyId);
        self::assertSame('ada@acme.test', $registration->admin->email);
        self::assertSame([CompanyRole::CompanyAdmin], $registration->admin->companyRoles);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'ada@acme.test',
            'password' => 'secret-password',
        ])->assertOk();
    }

    public function testCompanyAdminMayNotRegisterACompany(): void
    {
        $admin = UserFixture::companyUser(CompanyFixture::create(), CompanyRole::CompanyAdmin);

        try {
            $this->service()->registerCompany(AuthUserFixture::of($admin, CompanyRole::CompanyAdmin), $this->data());
            self::fail('The company admin was allowed to register a company.');
        } catch (AccessDeniedException) {
            $this->assertDatabaseCount('companies', 1);
        }
    }

    public function testTakenAdminEmailRegistersNothing(): void
    {
        UserFixture::create(null, [], email: 'ada@acme.test');

        try {
            $this->service()->registerCompany(AuthUserFixture::of(UserFixture::superadmin()), $this->data());
            self::fail('A taken e-mail was accepted.');
        } catch (UserEmailTakenException) {
            $this->assertDatabaseCount('companies', 0);
        }
    }

    public function testAFailedAdminLeavesNoCompany(): void
    {
        $superadmin = AuthUserFixture::of(UserFixture::superadmin());
        DB::table('roles')->where('name', CompanyRole::CompanyAdmin->value)->delete();
        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();

        try {
            $this->service()->registerCompany($superadmin, $this->data());
            self::fail('The admin was stored without the role.');
        } catch (RoleDoesNotExist) {
            $this->assertDatabaseCount('companies', 0);
            $this->assertDatabaseMissing('users', ['email' => 'ada@acme.test']);
        }
    }

    private function service(): CompanyService
    {
        return $this->app->make(CompanyService::class);
    }

    private function data(): CompanyRegisterData
    {
        return new CompanyRegisterData(
            name: 'Acme',
            adminName: 'Ada Admin',
            adminEmail: 'Ada@Acme.test',
            adminPassword: 'secret-password',
        );
    }
}
