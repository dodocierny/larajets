<?php

declare(strict_types=1);

namespace App\Api\V1\User\Service;

use App\Api\V1\User\Response\UserResponse;
use App\User\Data\UserData;
use App\User\Enum\CompanyRole;

readonly class UserResponseMapper
{
    public function mapUser(UserData $user): UserResponse
    {
        return new UserResponse(
            id: $user->id,
            name: $user->name,
            email: $user->email,
            locale: $user->locale->value,
            isActive: $user->isActive,
            companyRoles: array_map(static fn (CompanyRole $role): string => $role->value, $user->companyRoles),
        );
    }

    /**
     * @param list<UserData> $users
     *
     * @return list<UserResponse>
     */
    public function mapUsers(array $users): array
    {
        return array_map($this->mapUser(...), $users);
    }
}
