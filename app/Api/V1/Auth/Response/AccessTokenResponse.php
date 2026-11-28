<?php

declare(strict_types=1);

namespace App\Api\V1\Auth\Response;

use App\Api\V1\User\Response\UserResponse;

readonly class AccessTokenResponse
{
    public function __construct(
        public string $token,
        public string $expiresAt,
        public UserResponse $user,
    ) {
    }
}
