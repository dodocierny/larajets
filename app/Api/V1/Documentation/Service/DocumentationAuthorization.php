<?php

declare(strict_types=1);

namespace App\Api\V1\Documentation\Service;

use App\Auth\Data\AuthUserData;
use App\User\Enum\CompanyRole;

readonly class DocumentationAuthorization
{
    public function canView(AuthUserData $authUser): bool
    {
        return $authUser->isSuperadmin || \in_array(CompanyRole::ApiDocViewer, $authUser->companyRoles, true);
    }
}
