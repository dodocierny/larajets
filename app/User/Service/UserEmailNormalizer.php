<?php

declare(strict_types=1);

namespace App\User\Service;

readonly class UserEmailNormalizer
{
    public function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
