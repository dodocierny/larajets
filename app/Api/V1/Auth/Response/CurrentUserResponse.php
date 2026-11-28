<?php

declare(strict_types=1);

namespace App\Api\V1\Auth\Response;

use App\Api\V1\User\Response\UserResponse;

readonly class CurrentUserResponse
{
    public function __construct(
        public UserResponse $user,
        public ?CurrentCompanyResponse $company,
    ) {
    }
}
