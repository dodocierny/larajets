<?php

declare(strict_types=1);

namespace App\Api\V1\Auth\Response;

readonly class CurrentCompanyResponse
{
    public function __construct(
        public string $id,
        public string $name,
        public bool $isReadonly,
    ) {
    }
}
