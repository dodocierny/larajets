<?php

declare(strict_types=1);

namespace App\User\Data;

use App\User\Enum\CompanyRole;

readonly class UserUpdateData
{
    /**
     * @param list<CompanyRole> $companyRoles
     */
    public function __construct(
        public string $name,
        public bool $isActive,
        public array $companyRoles,
    ) {
    }
}
