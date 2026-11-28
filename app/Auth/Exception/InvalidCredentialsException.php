<?php

declare(strict_types=1);

namespace App\Auth\Exception;

use App\Common\Contract\DomainExceptionInterface;

class InvalidCredentialsException extends \RuntimeException implements DomainExceptionInterface
{
    public function __construct()
    {
        parent::__construct('The e-mail and password do not match an account.');
    }
}
