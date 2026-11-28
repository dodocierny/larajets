<?php

declare(strict_types=1);

namespace App\Auth\Exception;

use App\Common\Contract\DomainExceptionInterface;

class AuthUserWithoutCompanyException extends \RuntimeException implements DomainExceptionInterface
{
    public function __construct(string $userId)
    {
        parent::__construct(\sprintf('User %s belongs to no company.', $userId));
    }
}
