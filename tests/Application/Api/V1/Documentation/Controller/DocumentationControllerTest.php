<?php

declare(strict_types=1);

namespace Tests\Application\Api\V1\Documentation\Controller;

use App\User\Enum\CompanyRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\Fixture\CompanyFixture;
use Tests\Support\Fixture\UserFixture;
use Tests\TestCase;

class DocumentationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function testApiDocViewerReadsTheContract(): void
    {
        Sanctum::actingAs(UserFixture::companyUser(CompanyFixture::create(), CompanyRole::ApiDocViewer));

        $response = $this->getJson('/api/v1/docs/openapi');

        $response->assertOk();
        $response->assertJsonPath('data.openapi', '3.0.3');
        $response->assertJsonPath('data.info.title', 'Larajets API');
        $response->assertJsonPath('data.paths./api/v1/docs/openapi.get.operationId', 'getApiContract');
    }

    public function testSuperadminReadsTheContract(): void
    {
        Sanctum::actingAs(UserFixture::superadmin());

        $this->getJson('/api/v1/docs/openapi')->assertOk();
    }

    public function testCompanyAdminWithoutTheRoleMayNotReadTheContract(): void
    {
        Sanctum::actingAs(UserFixture::companyUser(
            CompanyFixture::create(),
            CompanyRole::CompanyAdmin,
            CompanyRole::ProjectCreator,
            CompanyRole::User,
        ));

        $response = $this->getJson('/api/v1/docs/openapi');

        $response->assertForbidden();
        $response->assertJsonPath('error.code', 'FORBIDDEN');
    }

    public function testTheContractNeedsAToken(): void
    {
        $this->getJson('/api/v1/docs/openapi')->assertUnauthorized();
    }
}
