<?php

declare(strict_types=1);

namespace App\Auth\Service;

use App\Auth\Exception\PasswordTooShortException;

readonly class PasswordRequirement
{
    public const int MIN_LENGTH = 8;

    /**
     * @throws PasswordTooShortException
     */
    public function assertAcceptable(#[\SensitiveParameter] string $password): void
    {
        if (mb_strlen($password) < self::MIN_LENGTH) {
            throw new PasswordTooShortException(self::MIN_LENGTH);
        }
    }
}
