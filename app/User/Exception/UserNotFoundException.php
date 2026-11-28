<?php

declare(strict_types=1);

namespace App\User\Exception;

use App\Common\Contract\DomainExceptionInterface;

class UserNotFoundException extends \RuntimeException implements DomainExceptionInterface
{
    public function __construct(string $userId)
    {
        parent::__construct(\sprintf('User %s does not exist.', $userId));
    }
}
