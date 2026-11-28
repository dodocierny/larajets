<?php

declare(strict_types=1);

namespace Tests\Application\Common\Model;

use App\Client\Model\Client;
use App\Common\Service\AuthorContext;
use App\User\Enum\CompanyRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Fixture\CompanyFixture;
use Tests\Support\Fixture\UserFixture;
use Tests\TestCase;

class HasAuthorColumnsTest extends TestCase
{
    use RefreshDatabase;

    public function testAnAuthorSetOnANewRowIsKept(): void
    {
        $company = CompanyFixture::create();
        $importer = UserFixture::companyUser($company, CompanyRole::CompanyAdmin);
        $editor = UserFixture::companyUser($company, CompanyRole::User);
        $this->app->make(AuthorContext::class)->actAs($editor->id);

        $client = new Client();
        $client->company_id = $company->id;
        $client->name = 'Imported';
        $client->is_active = true;
        $client->setAttribute('created_by', $importer->id);
        $client->save();

        $this->assertDatabaseHas('clients', ['id' => $client->id, 'created_by' => $importer->id, 'updated_by' => $editor->id]);
    }

    public function testTheSystemUserIsItsOwnAuthor(): void
    {
        $this->assertDatabaseHas('users', [
            'id' => AuthorContext::SYSTEM_USER_ID,
            'is_system' => true,
            'created_by' => AuthorContext::SYSTEM_USER_ID,
            'updated_by' => AuthorContext::SYSTEM_USER_ID,
        ]);
    }
}
