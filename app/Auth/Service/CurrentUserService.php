<?php

declare(strict_types=1);

namespace App\Auth\Service;

use App\Auth\Data\AuthUserData;
use App\Auth\Data\CurrentUserData;
use App\Auth\Exception\CurrentPasswordMismatchException;
use App\Auth\Exception\PasswordTooShortException;
use App\Auth\Repository\AccessTokenRepositoryInterface;
use App\Auth\Repository\UserCredentialsRepositoryInterface;
use App\Common\Contract\TransactionRunnerInterface;
use App\Common\Enum\Locale;
use App\Company\Repository\CompanyRepositoryInterface;
use App\User\Data\UserData;
use App\User\Exception\UserNotFoundException;
use App\User\Repository\UserRepositoryInterface;
use Illuminate\Contracts\Hashing\Hasher;

readonly class CurrentUserService
{
    public function __construct(
        private UserRepositoryInterface $repository,
        private CompanyRepositoryInterface $companyRepository,
        private UserCredentialsRepositoryInterface $credentialsRepository,
        private AccessTokenRepositoryInterface $accessTokenRepository,
        private Hasher $hasher,
        private TransactionRunnerInterface $transactionRunner,
        private PasswordRequirement $passwordRequirement,
    ) {
    }

    /**
     * @throws UserNotFoundException
     */
    public function getCurrentUser(AuthUserData $authUser): CurrentUserData
    {
        $user = $this->repository->findById($authUser->id) ?? throw new UserNotFoundException($authUser->id);

        return new CurrentUserData(
            user: $user,
            company: null === $user->companyId ? null : $this->companyRepository->findById($user->companyId),
        );
    }

    /**
     * @throws UserNotFoundException
     */
    public function changeLocale(AuthUserData $authUser, Locale $locale): UserData
    {
        return $this->repository->updateLocale($authUser->id, $locale) ?? throw new UserNotFoundException($authUser->id);
    }

    /**
     * @throws CurrentPasswordMismatchException
     * @throws PasswordTooShortException
     * @throws UserNotFoundException
     */
    public function changePassword(
        AuthUserData $authUser,
        #[\SensitiveParameter] string $currentPassword,
        #[\SensitiveParameter] string $newPassword,
    ): void {
        $this->passwordRequirement->assertAcceptable($newPassword);

        $credentials = $this->credentialsRepository->findCredentialsById($authUser->id)
            ?? throw new UserNotFoundException($authUser->id);

        if (!$this->hasher->check($currentPassword, $credentials->passwordHash)) {
            throw new CurrentPasswordMismatchException($authUser->id);
        }

        $this->transactionRunner->run(function () use ($authUser, $newPassword): void {
            $this->credentialsRepository->updatePassword($authUser->id, $newPassword);
            $this->accessTokenRepository->revokeAllOfUser($authUser->id, $authUser->accessTokenId);
        });
    }
}
