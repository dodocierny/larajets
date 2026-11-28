<?php

declare(strict_types=1);

namespace App\Auth\Exception;

use App\Common\Contract\DomainExceptionInterface;

class CurrentPasswordMismatchException extends \RuntimeException implements DomainExceptionInterface
{
    public function __construct(string $userId)
    {
        parent::__construct(\sprintf('The current password supplied for user %s is wrong.', $userId));
    }
}
