<?php

declare(strict_types=1);

namespace App\Api\V1\Client\Response;

readonly class ClientResponse
{
    public function __construct(
        public string $id,
        public string $name,
        public ?string $contactPerson,
        public ?string $email,
        public ?string $phone,
        public ?string $note,
        public bool $isActive,
    ) {
    }
}
