<?php

declare(strict_types=1);

namespace Tests\Application\Api\V1\Client\Controller;

use App\Common\Service\AuthorContext;
use App\Company\Model\Company;
use App\User\Enum\CompanyRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\Fixture\ClientFixture;
use Tests\Support\Fixture\CompanyFixture;
use Tests\Support\Fixture\UserFixture;
use Tests\TestCase;

class ClientControllerTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyFixture::create();
    }

    public function testCompanyAdminCreatesAClient(): void
    {
        $this->actAs(CompanyRole::CompanyAdmin);

        $response = $this->postJson('/api/v1/clients', [
            'name' => 'Globex',
            'contactPerson' => 'Hank Scorpio',
            'email' => 'hank@globex.test',
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.name', 'Globex');
        $response->assertJsonPath('data.contactPerson', 'Hank Scorpio');
        $response->assertJsonPath('data.phone', null);
        $response->assertJsonPath('data.isActive', true);
        $response->assertJsonMissingPath('data.companyId');
        $response->assertJsonMissingPath('data.createdAt');
        $this->assertDatabaseHas('clients', ['name' => 'Globex', 'company_id' => $this->company->id]);
    }

    public function testProjectCreatorCreatesAClient(): void
    {
        $this->actAs(CompanyRole::ProjectCreator);

        $this->postJson('/api/v1/clients', ['name' => 'Globex'])->assertCreated();
    }

    public function testPlainUserMayNotCreateAClient(): void
    {
        $this->actAs(CompanyRole::User);

        $response = $this->postJson('/api/v1/clients', ['name' => 'Globex']);

        $response->assertForbidden();
        $response->assertJsonPath('error.code', 'FORBIDDEN');
        $this->assertDatabaseCount('clients', 0);
    }

    public function testSuperadminHasNoCompanyToCreateAClientIn(): void
    {
        Sanctum::actingAs(UserFixture::superadmin());

        $this->postJson('/api/v1/clients', ['name' => 'Globex'])->assertForbidden();
    }

    public function testCreateValidatesTheBody(): void
    {
        $this->actAs(CompanyRole::CompanyAdmin);

        $response = $this->postJson('/api/v1/clients', ['email' => 'nope']);

        $response->assertUnprocessable();
        self::assertEqualsCanonicalizing(
            ['name', 'email'],
            array_unique(array_column((array) $response->json('error.violations'), 'field')),
        );
    }

    public function testPlainUserReadsAClientOfTheirCompany(): void
    {
        $this->actAs(CompanyRole::User);
        $client = ClientFixture::create($this->company, 'Globex');

        $response = $this->getJson('/api/v1/clients/'.$client->id);

        $response->assertOk();
        $response->assertJsonPath('data.id', $client->id);
        $response->assertJsonPath('data.name', 'Globex');
    }

    public function testClientOfAnotherCompanyIsNotFound(): void
    {
        $this->actAs(CompanyRole::CompanyAdmin);
        $foreign = ClientFixture::create(CompanyFixture::create('Other'), 'Foreign');

        $read = $this->getJson('/api/v1/clients/'.$foreign->id);
        $read->assertNotFound();
        $read->assertJsonPath('error.code', 'CLIENT_NOT_FOUND');

        $update = $this->putJson('/api/v1/clients/'.$foreign->id, ['name' => 'Taken over', 'isActive' => false]);
        $update->assertNotFound();
        $this->assertDatabaseHas('clients', ['id' => $foreign->id, 'name' => 'Foreign', 'is_active' => true]);
    }

    public function testCompanyAdminUpdatesAndDeactivatesAClient(): void
    {
        $this->actAs(CompanyRole::CompanyAdmin);
        $client = ClientFixture::create($this->company, 'Globex');

        $response = $this->putJson('/api/v1/clients/'.$client->id, [
            'name' => 'Globex Corporation',
            'isActive' => false,
            'note' => 'Contract ended.',
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.name', 'Globex Corporation');
        $response->assertJsonPath('data.isActive', false);
        $response->assertJsonPath('data.note', 'Contract ended.');
    }

    public function testWritesRecordTheirAuthor(): void
    {
        $client = ClientFixture::create($this->company, 'Initech');
        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'created_by' => AuthorContext::SYSTEM_USER_ID,
            'updated_by' => AuthorContext::SYSTEM_USER_ID,
        ]);

        $admin = UserFixture::companyUser($this->company, CompanyRole::CompanyAdmin);
        Sanctum::actingAs($admin);

        $this->putJson('/api/v1/clients/'.$client->id, ['name' => 'Initech Ltd', 'isActive' => true])->assertOk();
        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'created_by' => AuthorContext::SYSTEM_USER_ID,
            'updated_by' => $admin->id,
        ]);

        $this->postJson('/api/v1/clients', ['name' => 'Globex'])->assertCreated();
        $this->assertDatabaseHas('clients', ['name' => 'Globex', 'created_by' => $admin->id, 'updated_by' => $admin->id]);
    }

    public function testPlainUserMayNotUpdateAClient(): void
    {
        $this->actAs(CompanyRole::User);
        $client = ClientFixture::create($this->company, 'Globex');

        $this->putJson('/api/v1/clients/'.$client->id, ['name' => 'Changed', 'isActive' => true])->assertForbidden();
        $this->assertDatabaseHas('clients', ['id' => $client->id, 'name' => 'Globex']);
    }

    public function testListAnswersOnlyTheCompanyClientsOrderedByName(): void
    {
        $this->actAs(CompanyRole::User);
        ClientFixture::create($this->company, 'Initech');
        ClientFixture::create($this->company, 'Globex');
        ClientFixture::create(CompanyFixture::create('Other'), 'Foreign');

        $response = $this->getJson('/api/v1/clients');

        $response->assertOk();
        $response->assertJsonPath('data.*.name', ['Globex', 'Initech']);
        $response->assertJsonPath('metadata', [
            'status' => 'ok',
            'pagination' => ['page' => 1, 'perPage' => 25, 'total' => 2],
        ]);
    }

    public function testListFiltersBySearchAndActiveAndPaginates(): void
    {
        $this->actAs(CompanyRole::User);
        ClientFixture::create($this->company, 'Globex');
        ClientFixture::create($this->company, 'Globex Labs', isActive: false);
        ClientFixture::create($this->company, 'Initech');
        ClientFixture::create($this->company, '100% Glob_x');

        $this->getJson('/api/v1/clients?search=globex')->assertJsonPath('data.*.name', ['Globex', 'Globex Labs']);
        $this->getJson('/api/v1/clients?search=glob_x')->assertJsonPath('data.*.name', ['100% Glob_x']);
        $this->getJson('/api/v1/clients?search=globex&isActive=0')->assertJsonPath('data.*.name', ['Globex Labs']);
        $this->getJson('/api/v1/clients?isActive=1')->assertJsonPath('metadata.pagination.total', 3);

        $this->getJson('/api/v1/clients?search=globex&isActive=false')->assertJsonPath('data.*.name', ['Globex Labs']);
        $this->getJson('/api/v1/clients?isActive=true')->assertJsonPath('metadata.pagination.total', 3);
        $this->getJson('/api/v1/clients?isActive=maybe')->assertUnprocessable();

        $second = $this->getJson('/api/v1/clients?perPage=3&page=2');
        $second->assertJsonPath('data.*.name', ['Initech']);
        $second->assertJsonPath('metadata.pagination', ['page' => 2, 'perPage' => 3, 'total' => 4]);
    }

    public function testListSortsByTheRequestedField(): void
    {
        $this->actAs(CompanyRole::User);
        ClientFixture::create($this->company, 'Initech');
        ClientFixture::create($this->company, 'Globex');
        ClientFixture::create($this->company, 'Hooli');

        $this->getJson('/api/v1/clients?sort=-name')->assertJsonPath('data.*.name', ['Initech', 'Hooli', 'Globex']);
        $this->getJson('/api/v1/clients?sort=createdAt')->assertUnprocessable();
        $this->getJson('/api/v1/clients?sort=phone')->assertUnprocessable();
    }

    public function testListValidatesPaging(): void
    {
        $this->actAs(CompanyRole::User);

        $response = $this->getJson('/api/v1/clients?perPage=101&page=0');

        $response->assertUnprocessable();
        self::assertEqualsCanonicalizing(
            ['perPage', 'page'],
            array_unique(array_column((array) $response->json('error.violations'), 'field')),
        );
    }

    public function testClientsNeedAToken(): void
    {
        $this->getJson('/api/v1/clients')->assertUnauthorized();
    }

    public function testAReadonlyCompanyReadsItsClientsButChangesNone(): void
    {
        $this->company->is_readonly = true;
        $this->company->save();
        $this->actAs(CompanyRole::CompanyAdmin);
        $client = ClientFixture::create($this->company, 'Globex');

        $this->getJson('/api/v1/clients')->assertOk();
        $this->getJson('/api/v1/clients/'.$client->id)->assertOk();

        $created = $this->postJson('/api/v1/clients', ['name' => 'Initech']);
        $created->assertForbidden();
        $created->assertJsonPath('error.code', 'COMPANY_READONLY');
        $this->assertDatabaseMissing('clients', ['name' => 'Initech']);

        $updated = $this->putJson('/api/v1/clients/'.$client->id, ['name' => 'Renamed', 'isActive' => true]);
        $updated->assertForbidden();
        $updated->assertJsonPath('error.code', 'COMPANY_READONLY');
        $this->assertDatabaseHas('clients', ['id' => $client->id, 'name' => 'Globex']);
    }

    private function actAs(CompanyRole ...$roles): void
    {
        Sanctum::actingAs(UserFixture::companyUser($this->company, ...$roles));
    }
}
