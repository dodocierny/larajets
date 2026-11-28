<?php

declare(strict_types=1);

namespace App\Client\Service;

use App\Auth\Data\AuthUserData;
use App\User\Enum\CompanyRole;

readonly class ClientAuthorization
{
    private const array MANAGING_ROLES = [CompanyRole::CompanyAdmin, CompanyRole::ProjectCreator];

    public function canCreate(AuthUserData $authUser): bool
    {
        return $this->managesClients($authUser);
    }

    public function canUpdate(AuthUserData $authUser): bool
    {
        return $this->managesClients($authUser);
    }

    private function managesClients(AuthUserData $authUser): bool
    {
        return array_any(
            $authUser->companyRoles,
            static fn (CompanyRole $role): bool => \in_array($role, self::MANAGING_ROLES, true),
        );
    }
}
