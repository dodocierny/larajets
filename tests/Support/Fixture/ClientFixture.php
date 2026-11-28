<?php

declare(strict_types=1);

namespace Tests\Support\Fixture;

use App\Client\Model\Client;
use App\Company\Model\Company;

class ClientFixture
{
    public static function create(Company $company, string $name = 'Client', bool $isActive = true): Client
    {
        $client = new Client();
        $client->company_id = $company->id;
        $client->name = $name;
        $client->is_active = $isActive;
        $client->save();

        return $client;
    }
}
