<?php

declare(strict_types=1);

namespace App\Common\Exception;

use App\Common\Contract\DomainExceptionInterface;

class AccessDeniedException extends \RuntimeException implements DomainExceptionInterface
{
    public function __construct(string $userId, string $action)
    {
        parent::__construct(\sprintf('User %s may not %s.', $userId, $action));
    }
}
