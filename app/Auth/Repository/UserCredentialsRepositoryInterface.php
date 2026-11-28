<?php

declare(strict_types=1);

namespace App\Auth\Repository;

use App\Auth\Data\UserCredentialsData;
use Illuminate\Container\Attributes\Bind;

#[Bind(UserCredentialsRepository::class)]
interface UserCredentialsRepositoryInterface
{
    public function findCredentialsByEmail(string $email): ?UserCredentialsData;

    public function findCredentialsById(string $userId): ?UserCredentialsData;

    public function updatePassword(string $userId, #[\SensitiveParameter] string $password): void;
}
