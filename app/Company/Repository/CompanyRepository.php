<?php

declare(strict_types=1);

namespace App\Company\Repository;

use App\Company\Data\CompanyCreateData;
use App\Company\Data\CompanyData;
use App\Company\Data\CompanyLimitsData;
use App\Company\Model\Company;

class CompanyRepository implements CompanyRepositoryInterface
{
    public function create(CompanyCreateData $data): CompanyData
    {
        $company = new Company();
        $company->name = $data->name;
        $company->registered_at = $data->registeredAt;
        $company->is_readonly = $data->isReadonly;
        $company->is_deactivated = $data->isDeactivated;
        $company->save();

        return $this->mapCompany($company);
    }

    public function findById(string $id): ?CompanyData
    {
        $company = Company::query()->find($id);

        return $company instanceof Company ? $this->mapCompany($company) : null;
    }

    public function lockLimits(string $id): CompanyLimitsData
    {
        $company = Company::query()->lockForUpdate()->findOrFail($id);

        return new CompanyLimitsData(
            maxUsers: $company->max_users,
            maxProjects: $company->max_projects,
            maxTasksPerProject: $company->max_tasks_per_project,
            maxStorageMb: $company->max_storage_mb,
        );
    }

    private function mapCompany(Company $company): CompanyData
    {
        return new CompanyData(
            id: $company->id,
            name: $company->name,
            registeredAt: $company->registered_at,
            isReadonly: $company->is_readonly,
            isDeactivated: $company->is_deactivated,
        );
    }
}
