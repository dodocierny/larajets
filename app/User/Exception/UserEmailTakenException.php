<?php

declare(strict_types=1);

namespace App\User\Exception;

use App\Common\Contract\DomainExceptionInterface;

class UserEmailTakenException extends \RuntimeException implements DomainExceptionInterface
{
    public function __construct(string $email)
    {
        parent::__construct(\sprintf('The e-mail %s already belongs to a user.', $email));
    }
}
