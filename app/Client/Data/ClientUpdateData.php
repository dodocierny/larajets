<?php

declare(strict_types=1);

namespace App\Client\Data;

readonly class ClientUpdateData
{
    public function __construct(
        public string $name,
        public ?string $contactPerson,
        public ?string $email,
        public ?string $phone,
        public ?string $note,
        public bool $isActive,
    ) {
    }
}
