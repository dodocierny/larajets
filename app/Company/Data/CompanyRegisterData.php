<?php

declare(strict_types=1);

namespace App\Company\Data;

readonly class CompanyRegisterData
{
    public function __construct(
        public string $name,
        public string $adminName,
        public string $adminEmail,
        #[\SensitiveParameter]
        public string $adminPassword,
    ) {
    }
}
