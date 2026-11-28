<?php

declare(strict_types=1);

namespace App\Client\Data;

readonly class ClientData
{
    public function __construct(
        public string $id,
        public string $companyId,
        public string $name,
        public ?string $contactPerson,
        public ?string $email,
        public ?string $phone,
        public ?string $note,
        public bool $isActive,
    ) {
    }
}
