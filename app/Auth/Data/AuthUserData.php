<?php

declare(strict_types=1);

namespace App\Auth\Data;

use App\Common\Enum\Locale;
use App\User\Enum\CompanyRole;

readonly class AuthUserData
{
    /**
     * @param list<CompanyRole> $companyRoles
     */
    public function __construct(
        public string $id,
        public ?string $companyId,
        public bool $isSuperadmin,
        public array $companyRoles,
        public Locale $locale,
        public ?int $accessTokenId = null,
        public bool $isCompanyReadonly = false,
    ) {
    }
}
