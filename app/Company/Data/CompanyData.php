<?php

declare(strict_types=1);

namespace App\Company\Data;

use Carbon\CarbonImmutable;

readonly class CompanyData
{
    public function __construct(
        public string $id,
        public string $name,
        public CarbonImmutable $registeredAt,
        public bool $isReadonly,
        public bool $isDeactivated,
    ) {
    }
}
