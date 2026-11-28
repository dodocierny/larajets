<?php

declare(strict_types=1);

namespace Tests\Application\User\Service;

use App\User\Data\UserCreateData;
use App\User\Enum\CompanyRole;
use App\User\Service\UserRegistrar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Exceptions\RoleDoesNotExist;
use Spatie\Permission\PermissionRegistrar;
use Tests\Support\Fixture\CompanyFixture;
use Tests\TestCase;

class UserRegistrarTest extends TestCase
{
    use RefreshDatabase;

    public function testAFailedRoleAssignmentLeavesNoUser(): void
    {
        $company = CompanyFixture::create();
        DB::table('roles')->where('name', CompanyRole::User->value)->delete();
        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();

        try {
            $this->app->make(UserRegistrar::class)->registerUser(
                new UserCreateData('Ada', 'ada@acme.test', 'secret-password', [CompanyRole::User]),
                $company->id,
            );
            self::fail('The user was stored without the role.');
        } catch (RoleDoesNotExist) {
            $this->assertDatabaseMissing('users', ['email' => 'ada@acme.test']);
        }
    }
}
