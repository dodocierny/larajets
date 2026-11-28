<?php

declare(strict_types=1);

namespace App\Auth\Data;

use App\User\Data\UserData;

readonly class UserCredentialsData
{
    public function __construct(
        public UserData $user,
        #[\SensitiveParameter]
        public string $passwordHash,
    ) {
    }
}
