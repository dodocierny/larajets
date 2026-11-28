<?php

declare(strict_types=1);

namespace App\User\Data;

use App\Common\Enum\Locale;
use App\User\Enum\CompanyRole;

readonly class UserData
{
    /**
     * @param list<CompanyRole> $companyRoles
     */
    public function __construct(
        public string $id,
        public ?string $companyId,
        public string $name,
        public string $email,
        public Locale $locale,
        public bool $isActive,
        public bool $isSuperadmin,
        public array $companyRoles,
    ) {
    }
}
