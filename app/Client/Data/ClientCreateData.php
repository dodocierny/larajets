<?php

declare(strict_types=1);

namespace App\Client\Data;

readonly class ClientCreateData
{
    public function __construct(
        public string $name,
        public ?string $contactPerson = null,
        public ?string $email = null,
        public ?string $phone = null,
        public ?string $note = null,
    ) {
    }
}
