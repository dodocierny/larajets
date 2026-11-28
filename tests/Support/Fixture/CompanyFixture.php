<?php

declare(strict_types=1);

namespace Tests\Support\Fixture;

use App\Company\Model\Company;
use Carbon\CarbonImmutable;

class CompanyFixture
{
    public static function create(string $name = 'Acme'): Company
    {
        $company = new Company();
        $company->name = $name;
        $company->registered_at = CarbonImmutable::now();
        $company->save();

        return $company;
    }
}
