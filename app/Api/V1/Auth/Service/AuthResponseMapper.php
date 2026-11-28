<?php

declare(strict_types=1);

namespace App\Api\V1\Auth\Service;

use App\Api\V1\Auth\Response\AccessTokenResponse;
use App\Api\V1\Auth\Response\CurrentCompanyResponse;
use App\Api\V1\Auth\Response\CurrentUserResponse;
use App\Api\V1\User\Service\UserResponseMapper;
use App\Auth\Data\AccessTokenData;
use App\Auth\Data\CurrentUserData;
use App\Company\Data\CompanyData;

readonly class AuthResponseMapper
{
    public function __construct(
        private UserResponseMapper $userResponseMapper,
    ) {
    }

    public function mapAccessToken(AccessTokenData $accessToken): AccessTokenResponse
    {
        return new AccessTokenResponse(
            token: $accessToken->token,
            expiresAt: $accessToken->expiresAt->format(\DATE_ATOM),
            user: $this->userResponseMapper->mapUser($accessToken->user),
        );
    }

    public function mapCurrentUser(CurrentUserData $currentUser): CurrentUserResponse
    {
        return new CurrentUserResponse(
            user: $this->userResponseMapper->mapUser($currentUser->user),
            company: $currentUser->company instanceof CompanyData
                ? $this->mapCurrentCompany($currentUser->company)
                : null,
        );
    }

    private function mapCurrentCompany(CompanyData $company): CurrentCompanyResponse
    {
        return new CurrentCompanyResponse(
            id: $company->id,
            name: $company->name,
            isReadonly: $company->isReadonly,
        );
    }
}
