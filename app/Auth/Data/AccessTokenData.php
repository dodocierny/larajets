<?php

declare(strict_types=1);

namespace App\Auth\Data;

use App\User\Data\UserData;
use Carbon\CarbonImmutable;

readonly class AccessTokenData
{
    public function __construct(
        #[\SensitiveParameter]
        public string $token,
        public CarbonImmutable $expiresAt,
        public UserData $user,
    ) {
    }
}
