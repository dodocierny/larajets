<?php

declare(strict_types=1);

namespace App\User\Service;

use App\Auth\Data\AuthUserData;
use App\User\Enum\CompanyRole;

readonly class UserAuthorization
{
    public function canCreate(AuthUserData $authUser): bool
    {
        return $this->administersCompany($authUser);
    }

    public function canUpdate(AuthUserData $authUser): bool
    {
        return $this->administersCompany($authUser);
    }

    public function canListAll(AuthUserData $authUser): bool
    {
        return $authUser->isSuperadmin;
    }

    public function canChangeCompanyRolesInAnyCompany(AuthUserData $authUser): bool
    {
        return $authUser->isSuperadmin;
    }

    private function administersCompany(AuthUserData $authUser): bool
    {
        return \in_array(CompanyRole::CompanyAdmin, $authUser->companyRoles, true);
    }
}
