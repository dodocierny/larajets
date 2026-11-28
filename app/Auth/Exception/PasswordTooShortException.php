<?php

declare(strict_types=1);

namespace App\Auth\Exception;

use App\Common\Contract\DomainExceptionInterface;

class PasswordTooShortException extends \RuntimeException implements DomainExceptionInterface
{
    public function __construct(
        public readonly int $minLength,
    ) {
        parent::__construct(\sprintf('The password needs at least %d characters.', $minLength));
    }
}
