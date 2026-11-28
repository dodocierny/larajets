<?php

declare(strict_types=1);

namespace App\Api\V1\User\Response;

readonly class UserResponse
{
    /**
     * @param list<string> $companyRoles
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $email,
        public string $locale,
        public bool $isActive,
        public array $companyRoles,
    ) {
    }
}
