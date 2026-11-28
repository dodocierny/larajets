<?php

declare(strict_types=1);

namespace App\Auth\Service;

use App\Auth\Data\AuthUserData;
use App\Auth\Exception\AuthUserWithoutCompanyException;
use App\Company\Exception\CompanyReadonlyException;

readonly class AuthUserCompanyResolver
{
    /**
     * @throws AuthUserWithoutCompanyException
     */
    public function resolveCompanyIdForRead(AuthUserData $authUser): string
    {
        return $authUser->companyId ?? throw new AuthUserWithoutCompanyException($authUser->id);
    }

    /**
     * @throws AuthUserWithoutCompanyException
     * @throws CompanyReadonlyException
     */
    public function resolveCompanyIdForWrite(AuthUserData $authUser): string
    {
        $companyId = $this->resolveCompanyIdForRead($authUser);

        if ($authUser->isCompanyReadonly) {
            throw new CompanyReadonlyException($companyId);
        }

        return $companyId;
    }
}
