<?php

declare(strict_types=1);

namespace App\Auth\Data;

use App\Company\Data\CompanyData;
use App\User\Data\UserData;

readonly class CurrentUserData
{
    public function __construct(
        public UserData $user,
        public ?CompanyData $company,
    ) {
    }
}
