<?php

declare(strict_types=1);

namespace App\Auth\Repository;

use App\Auth\Data\UserCredentialsData;
use App\User\Model\User;
use App\User\Repository\UserDataMapper;

class UserCredentialsRepository implements UserCredentialsRepositoryInterface
{
    public function __construct(
        private readonly UserDataMapper $mapper,
    ) {
    }

    public function findCredentialsByEmail(string $email): ?UserCredentialsData
    {
        $user = User::query()->whereNotSystem()->whereEmail($email)->first();

        return $user instanceof User ? $this->mapCredentials($user) : null;
    }

    public function findCredentialsById(string $userId): ?UserCredentialsData
    {
        $user = User::query()->find($userId);

        return $user instanceof User ? $this->mapCredentials($user) : null;
    }

    public function updatePassword(string $userId, #[\SensitiveParameter] string $password): void
    {
        $user = User::query()->findOrFail($userId);
        $user->password = $password;
        $user->save();
    }

    private function mapCredentials(User $user): UserCredentialsData
    {
        return new UserCredentialsData($this->mapper->mapUser($user), $user->password);
    }
}
