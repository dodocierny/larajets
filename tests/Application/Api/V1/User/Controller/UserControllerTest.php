<?php

declare(strict_types=1);

namespace Tests\Application\Api\V1\User\Controller;

use App\Company\Model\Company;
use App\User\Enum\CompanyRole;
use App\User\Model\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\Fixture\CompanyFixture;
use Tests\Support\Fixture\UserFixture;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    private const array BODY = [
        'name' => 'Nina New',
        'email' => 'Nina@Acme.test',
        'password' => 'secret-password',
        'companyRoles' => ['project-creator', 'user'],
    ];

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyFixture::create();
    }

    public function testCompanyAdminCreatesAUserInTheirCompany(): void
    {
        $this->actAs(CompanyRole::CompanyAdmin);

        $response = $this->postJson('/api/v1/users', self::BODY);

        $response->assertCreated();
        $response->assertJsonPath('data.email', 'nina@acme.test');
        $this->assertDatabaseHas('users', ['email' => 'nina@acme.test', 'company_id' => $this->company->id]);
        $response->assertJsonPath('data.isActive', true);
        $response->assertJsonMissingPath('data.isSuperadmin');
        $response->assertJsonMissingPath('data.companyId');
        $response->assertJsonPath('data.companyRoles', ['project-creator', 'user']);

        $this->app->make('auth')->forgetGuards();
        $this->postJson('/api/v1/auth/login', [
            'email' => 'nina@acme.test',
            'password' => 'secret-password',
        ])->assertOk();
    }

    public function testOnlyACompanyAdminCreatesUsers(): void
    {
        $this->actAs(CompanyRole::ProjectCreator, CompanyRole::User);

        $response = $this->postJson('/api/v1/users', self::BODY);

        $response->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'nina@acme.test']);
    }

    public function testCreateRejectsATakenEmail(): void
    {
        $this->actAs(CompanyRole::CompanyAdmin);
        UserFixture::create(CompanyFixture::create('Other')->id, [], email: 'nina@acme.test');

        $response = $this->postJson('/api/v1/users', self::BODY);

        $response->assertConflict();
        $response->assertJsonPath('error.code', 'EMAIL_TAKEN');
    }

    public function testCreateValidatesTheRoles(): void
    {
        $this->actAs(CompanyRole::CompanyAdmin);

        $empty = $this->postJson('/api/v1/users', ['companyRoles' => []] + self::BODY);
        $empty->assertUnprocessable();
        $empty->assertJsonPath('error.violations.0.field', 'companyRoles');

        $unknown = $this->postJson('/api/v1/users', ['companyRoles' => ['user', 'owner']] + self::BODY);
        $unknown->assertUnprocessable();
        $unknown->assertJsonPath('error.violations', [
            ['field' => 'companyRoles.1', 'message' => 'The selected value is not allowed.'],
        ]);
    }

    public function testCompanyAdminUpdatesAUser(): void
    {
        $this->actAs(CompanyRole::CompanyAdmin);
        $user = UserFixture::companyUser($this->company, CompanyRole::User);

        $response = $this->putJson('/api/v1/users/'.$user->id, [
            'name' => 'Renamed',
            'isActive' => true,
            'companyRoles' => ['project-creator'],
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.name', 'Renamed');
        $response->assertJsonPath('data.email', $user->email);
        $response->assertJsonPath('data.companyRoles', ['project-creator']);
    }

    public function testCompanyAdminGrantsTheApiDocViewerRole(): void
    {
        $this->actAs(CompanyRole::CompanyAdmin);
        $user = UserFixture::companyUser($this->company, CompanyRole::User);

        $response = $this->putJson('/api/v1/users/'.$user->id, [
            'name' => $user->name,
            'isActive' => true,
            'companyRoles' => ['user', 'api-doc-viewer'],
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.companyRoles', ['user', 'api-doc-viewer']);
    }

    public function testDeactivatingAUserRevokesTheirTokens(): void
    {
        $this->actAs(CompanyRole::CompanyAdmin);
        $user = UserFixture::companyUser($this->company, CompanyRole::User);
        $user->createToken('device');

        $response = $this->putJson('/api/v1/users/'.$user->id, [
            'name' => $user->name,
            'isActive' => false,
            'companyRoles' => ['user'],
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.isActive', false);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function testCompanyAdminMayNotRemoveTheirOwnAdministratorAccess(): void
    {
        $admin = $this->actAs(CompanyRole::CompanyAdmin);

        $this->putJson('/api/v1/users/'.$admin->id, [
            'name' => 'Me',
            'isActive' => true,
            'companyRoles' => ['user'],
        ])->assertForbidden();

        $this->putJson('/api/v1/users/'.$admin->id, [
            'name' => 'Me',
            'isActive' => false,
            'companyRoles' => ['company-admin'],
        ])->assertForbidden();

        $this->putJson('/api/v1/users/'.$admin->id, [
            'name' => 'Me',
            'isActive' => true,
            'companyRoles' => ['company-admin', 'user'],
        ])->assertOk();
    }

    public function testPlainUserMayNotUpdateAUser(): void
    {
        $this->actAs(CompanyRole::User);
        $user = UserFixture::companyUser($this->company, CompanyRole::User);

        $this->putJson('/api/v1/users/'.$user->id, [
            'name' => 'Renamed',
            'isActive' => true,
            'companyRoles' => ['company-admin'],
        ])->assertForbidden();
    }

    public function testUserOfAnotherCompanyIsNotFound(): void
    {
        $this->actAs(CompanyRole::CompanyAdmin);
        $foreign = UserFixture::companyUser(CompanyFixture::create('Other'), CompanyRole::User);
        $superadmin = UserFixture::superadmin();

        $read = $this->getJson('/api/v1/users/'.$foreign->id);
        $read->assertNotFound();
        $read->assertJsonPath('error.code', 'USER_NOT_FOUND');

        $this->getJson('/api/v1/users/'.$superadmin->id)->assertNotFound();
        $this->putJson('/api/v1/users/'.$foreign->id, [
            'name' => 'Taken over',
            'isActive' => false,
            'companyRoles' => ['user'],
        ])->assertNotFound();
        $this->assertDatabaseHas('users', ['id' => $foreign->id, 'is_active' => true]);
    }

    public function testPlainUserReadsAndListsTheUsersOfTheirCompany(): void
    {
        $user = $this->actAs(CompanyRole::User);
        $colleague = UserFixture::create($this->company->id, [CompanyRole::User], isActive: false, email: 'zed@acme.test');
        UserFixture::companyUser(CompanyFixture::create('Other'), CompanyRole::User);
        UserFixture::superadmin();

        $this->getJson('/api/v1/users/'.$colleague->id)->assertOk()->assertJsonPath('data.email', 'zed@acme.test');

        $list = $this->getJson('/api/v1/users?sort=email');
        $list->assertOk();
        $list->assertJsonPath('data.*.email', [$user->email, 'zed@acme.test']);
        $list->assertJsonPath('metadata.pagination', ['page' => 1, 'perPage' => 25, 'total' => 2]);

        $this->getJson('/api/v1/users?isActive=true')->assertJsonPath('data.*.email', [$user->email]);
        $this->getJson('/api/v1/users?search=ZED@')->assertJsonPath('data.*.email', ['zed@acme.test']);
        $this->getJson('/api/v1/users?sort=-email')->assertJsonPath('data.0.email', 'zed@acme.test');
        $this->getJson('/api/v1/users?sort=password')->assertUnprocessable();
    }

    public function testSuperadminHasNoCompanyUsers(): void
    {
        Sanctum::actingAs(UserFixture::superadmin());

        $this->getJson('/api/v1/users')->assertForbidden();
    }

    public function testAReadonlyCompanyReadsItsUsersButChangesNone(): void
    {
        $this->company->is_readonly = true;
        $this->company->save();
        $this->actAs(CompanyRole::CompanyAdmin);
        $user = UserFixture::companyUser($this->company, CompanyRole::User);

        $this->getJson('/api/v1/users')->assertOk();
        $this->getJson('/api/v1/users/'.$user->id)->assertOk();

        $created = $this->postJson('/api/v1/users', self::BODY);
        $created->assertForbidden();
        $created->assertJsonPath('error.code', 'COMPANY_READONLY');
        $this->assertDatabaseMissing('users', ['email' => 'nina@acme.test']);

        $updated = $this->putJson('/api/v1/users/'.$user->id, [
            'name' => 'Renamed',
            'isActive' => true,
            'companyRoles' => ['user'],
        ]);
        $updated->assertForbidden();
        $updated->assertJsonPath('error.code', 'COMPANY_READONLY');
        $this->assertDatabaseMissing('users', ['id' => $user->id, 'name' => 'Renamed']);
    }

    public function testCreateIsRefusedOnceTheLimitOfActiveUsersIsReached(): void
    {
        $this->company->max_users = 2;
        $this->company->save();
        $this->actAs(CompanyRole::CompanyAdmin);
        UserFixture::create($this->company->id, [CompanyRole::User], isActive: false);

        $this->postJson('/api/v1/users', self::BODY)->assertCreated();

        $response = $this->postJson('/api/v1/users', ['email' => 'second@acme.test'] + self::BODY);

        $response->assertConflict();
        $response->assertJsonPath('error.code', 'USER_LIMIT_REACHED');
        $this->assertDatabaseMissing('users', ['email' => 'second@acme.test']);
    }

    public function testReactivatingIsRefusedAtTheLimitWhileOtherChangesStillWork(): void
    {
        $this->company->max_users = 1;
        $this->company->save();
        $admin = $this->actAs(CompanyRole::CompanyAdmin);
        $inactive = UserFixture::create($this->company->id, [CompanyRole::User], isActive: false);

        $response = $this->putJson('/api/v1/users/'.$inactive->id, [
            'name' => 'Back Again',
            'isActive' => true,
            'companyRoles' => ['user'],
        ]);

        $response->assertConflict();
        $response->assertJsonPath('error.code', 'USER_LIMIT_REACHED');
        $this->assertDatabaseHas('users', ['id' => $inactive->id, 'is_active' => false]);

        $this->putJson('/api/v1/users/'.$admin->id, [
            'name' => 'Renamed Admin',
            'isActive' => true,
            'companyRoles' => ['company-admin'],
        ])->assertOk();
    }

    private function actAs(CompanyRole ...$roles): User
    {
        $user = UserFixture::companyUser($this->company, ...$roles);
        Sanctum::actingAs($user);

        return $user;
    }
}
