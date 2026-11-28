<?php

declare(strict_types=1);

namespace App\Api\V1\Documentation\Data;

readonly class ApiContractData
{
    /**
     * @param array<array-key, mixed> $document
     */
    public function __construct(
        public array $document,
    ) {
    }
}
