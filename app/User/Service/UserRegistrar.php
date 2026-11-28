<?php

declare(strict_types=1);

namespace App\User\Service;

use App\Auth\Exception\PasswordTooShortException;
use App\Auth\Service\PasswordRequirement;
use App\Common\Contract\TransactionRunnerInterface;
use App\User\Data\UserCreateData;
use App\User\Data\UserData;
use App\User\Exception\UserEmailTakenException;
use App\User\Repository\UserRepositoryInterface;

readonly class UserRegistrar
{
    public function __construct(
        private UserRepositoryInterface $repository,
        private UserEmailNormalizer $emailNormalizer,
        private TransactionRunnerInterface $transactionRunner,
        private PasswordRequirement $passwordRequirement,
    ) {
    }

    /**
     * @throws PasswordTooShortException
     * @throws UserEmailTakenException
     */
    public function registerUser(UserCreateData $data, ?string $companyId, bool $isSuperadmin = false): UserData
    {
        $this->passwordRequirement->assertAcceptable($data->password);

        $email = $this->emailNormalizer->normalizeEmail($data->email);

        if ($this->repository->existsByEmail($email)) {
            throw new UserEmailTakenException($email);
        }

        $normalized = new UserCreateData($data->name, $email, $data->password, $data->companyRoles, $data->locale);

        return $this->transactionRunner->run(
            fn (): UserData => $this->repository->create($normalized, $companyId, $isSuperadmin),
        );
    }
}
