<?php

declare(strict_types=1);

namespace App\User\Repository;

use App\Common\Enum\Locale;
use App\User\Data\UserData;
use App\User\Enum\CompanyRole;
use App\User\Model\User;

class UserDataMapper
{
    public function mapUser(User $user): UserData
    {
        return new UserData(
            id: $user->id,
            companyId: $user->company_id,
            name: $user->name,
            email: $user->email,
            locale: Locale::from($user->locale),
            isActive: $user->is_active,
            isSuperadmin: $user->is_superadmin,
            companyRoles: $this->mapCompanyRoles($user),
        );
    }

    /**
     * @return list<CompanyRole>
     */
    public function mapCompanyRoles(User $user): array
    {
        return array_values(array_filter(
            CompanyRole::cases(),
            static fn (CompanyRole $role): bool => $user->hasRole($role),
        ));
    }
}
