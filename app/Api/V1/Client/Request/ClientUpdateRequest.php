<?php

declare(strict_types=1);

namespace App\Api\V1\Client\Request;

use App\Api\Common\Transport\Request\BaseApiRequest;
use Spatie\LaravelData\Attributes\Validation\Email;
use Spatie\LaravelData\Attributes\Validation\Max;

readonly class ClientUpdateRequest extends BaseApiRequest
{
    public function __construct(
        #[Max(255)]
        public string $name,
        public bool $isActive,
        #[Max(255)]
        public ?string $contactPerson = null,
        #[Email, Max(255)]
        public ?string $email = null,
        #[Max(255)]
        public ?string $phone = null,
        #[Max(10000)]
        public ?string $note = null,
    ) {
    }
}
