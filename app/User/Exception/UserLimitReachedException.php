<?php

declare(strict_types=1);

namespace App\User\Exception;

use App\Common\Contract\DomainExceptionInterface;

class UserLimitReachedException extends \RuntimeException implements DomainExceptionInterface
{
    public function __construct(string $companyId, int $maxUsers)
    {
        parent::__construct(\sprintf('Company %s already has its %d active users.', $companyId, $maxUsers));
    }
}
