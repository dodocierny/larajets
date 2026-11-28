<?php

declare(strict_types=1);

namespace App\Auth\Repository;

use App\Auth\Data\AuthUserData;
use App\Common\Enum\Locale;
use App\User\Model\User;
use App\User\Repository\UserDataMapper;
use Illuminate\Contracts\Auth\Factory;

class AuthUserRepository implements AuthUserRepositoryInterface
{
    public function __construct(
        private readonly Factory $auth,
        private readonly UserDataMapper $mapper,
    ) {
    }

    public function findAuthenticated(): ?AuthUserData
    {
        $user = $this->auth->guard()->user();

        if (!$user instanceof User || !$user->is_active) {
            return null;
        }

        $company = $user->company;

        if (true === $company?->is_deactivated) {
            return null;
        }

        $accessTokenId = $user->currentAccessToken()->getKey();

        return new AuthUserData(
            id: $user->id,
            companyId: $user->company_id,
            isSuperadmin: $user->is_superadmin,
            companyRoles: $this->mapper->mapCompanyRoles($user),
            locale: Locale::from($user->locale),
            accessTokenId: \is_int($accessTokenId) ? $accessTokenId : null,
            isCompanyReadonly: true === $company?->is_readonly,
        );
    }
}
