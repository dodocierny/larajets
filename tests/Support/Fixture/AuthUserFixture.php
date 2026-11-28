<?php

declare(strict_types=1);

namespace Tests\Support\Fixture;

use App\Auth\Data\AuthUserData;
use App\Common\Enum\Locale;
use App\User\Enum\CompanyRole;
use App\User\Model\User;

class AuthUserFixture
{
    public static function of(User $user, CompanyRole ...$roles): AuthUserData
    {
        return new AuthUserData(
            id: $user->id,
            companyId: $user->company_id,
            isSuperadmin: $user->is_superadmin,
            companyRoles: array_values($roles),
            locale: Locale::from($user->locale),
            isCompanyReadonly: true === $user->company?->is_readonly,
        );
    }
}
