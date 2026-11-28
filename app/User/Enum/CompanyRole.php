<?php

declare(strict_types=1);

namespace App\User\Enum;

enum CompanyRole: string
{
    case CompanyAdmin = 'company-admin';
    case ProjectCreator = 'project-creator';
    case User = 'user';
    case ApiDocViewer = 'api-doc-viewer';
}
