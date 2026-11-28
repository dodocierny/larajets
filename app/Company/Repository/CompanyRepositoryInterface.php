<?php

declare(strict_types=1);

namespace App\Company\Repository;

use App\Company\Data\CompanyCreateData;
use App\Company\Data\CompanyData;
use App\Company\Data\CompanyLimitsData;
use Illuminate\Container\Attributes\Bind;

#[Bind(CompanyRepository::class)]
interface CompanyRepositoryInterface
{
    public function create(CompanyCreateData $data): CompanyData;

    public function findById(string $id): ?CompanyData;

    public function lockLimits(string $id): CompanyLimitsData;
}
