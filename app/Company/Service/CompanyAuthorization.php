<?php

declare(strict_types=1);

namespace App\Company\Service;

use App\Auth\Data\AuthUserData;

readonly class CompanyAuthorization
{
    public function canRegister(AuthUserData $authUser): bool
    {
        return $authUser->isSuperadmin;
    }
}
