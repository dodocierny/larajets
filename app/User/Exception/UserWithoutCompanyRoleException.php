<?php

declare(strict_types=1);

namespace App\User\Exception;

use App\Common\Contract\DomainExceptionInterface;

class UserWithoutCompanyRoleException extends \RuntimeException implements DomainExceptionInterface
{
    public function __construct()
    {
        parent::__construct('A user of a company needs at least one company role.');
    }
}
