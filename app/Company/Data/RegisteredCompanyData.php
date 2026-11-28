<?php

declare(strict_types=1);

namespace App\Company\Data;

use App\User\Data\UserData;

readonly class RegisteredCompanyData
{
    public function __construct(
        public CompanyData $company,
        public UserData $admin,
    ) {
    }
}
