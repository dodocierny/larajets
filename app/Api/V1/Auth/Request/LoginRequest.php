<?php

declare(strict_types=1);

namespace App\Api\V1\Auth\Request;

use App\Api\Common\Transport\Request\BaseApiRequest;
use Spatie\LaravelData\Attributes\Validation\Email;
use Spatie\LaravelData\Attributes\Validation\Max;

readonly class LoginRequest extends BaseApiRequest
{
    public function __construct(
        #[Email, Max(255)]
        public string $email,
        #[\SensitiveParameter]
        #[Max(255)]
        public string $password,
        #[Max(255)]
        public string $deviceName = 'api',
    ) {
    }
}
