<?php

declare(strict_types=1);

namespace App\User\Data;

use App\Common\Enum\Locale;
use App\User\Enum\CompanyRole;

readonly class UserCreateData
{
    /**
     * @param list<CompanyRole> $companyRoles
     */
    public function __construct(
        public string $name,
        public string $email,
        #[\SensitiveParameter]
        public string $password,
        public array $companyRoles = [],
        public Locale $locale = Locale::En,
    ) {
    }
}
