<?php

declare(strict_types=1);

namespace App\Company\Data;

use Carbon\CarbonImmutable;

readonly class CompanyCreateData
{
    public function __construct(
        public string $name,
        public CarbonImmutable $registeredAt,
        public bool $isReadonly = false,
        public bool $isDeactivated = false,
    ) {
    }
}
