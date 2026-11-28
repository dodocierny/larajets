<?php

declare(strict_types=1);

namespace App\Company\Exception;

use App\Common\Contract\DomainExceptionInterface;

class CompanyReadonlyException extends \RuntimeException implements DomainExceptionInterface
{
    public function __construct(string $companyId)
    {
        parent::__construct(\sprintf('Company %s is read-only.', $companyId));
    }
}
