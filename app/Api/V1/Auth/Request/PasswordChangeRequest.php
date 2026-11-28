<?php

declare(strict_types=1);

namespace App\Api\V1\Auth\Request;

use App\Api\Common\Transport\Request\BaseApiRequest;
use App\Auth\Service\PasswordRequirement;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

readonly class PasswordChangeRequest extends BaseApiRequest
{
    public function __construct(
        #[\SensitiveParameter]
        #[Max(255)]
        public string $currentPassword,
        #[\SensitiveParameter]
        #[Min(PasswordRequirement::MIN_LENGTH), Max(255)]
        public string $newPassword,
    ) {
    }
}
