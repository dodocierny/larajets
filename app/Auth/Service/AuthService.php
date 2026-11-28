<?php

declare(strict_types=1);

namespace App\Auth\Service;

use App\Auth\Data\AccessTokenData;
use App\Auth\Data\AuthUserData;
use App\Auth\Data\UserCredentialsData;
use App\Auth\Exception\InvalidCredentialsException;
use App\Auth\Exception\UserInactiveException;
use App\Auth\Repository\AccessTokenRepositoryInterface;
use App\Auth\Repository\UserCredentialsRepositoryInterface;
use App\Company\Exception\CompanyDeactivatedException;
use App\Company\Repository\CompanyRepositoryInterface;
use App\User\Service\UserEmailNormalizer;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Hashing\Hasher;

readonly class AuthService
{
    public function __construct(
        private CompanyRepositoryInterface $companyRepository,
        private UserCredentialsRepositoryInterface $credentialsRepository,
        private AccessTokenRepositoryInterface $accessTokenRepository,
        private UserEmailNormalizer $emailNormalizer,
        private Hasher $hasher,
        #[Config('auth.token_lifetime_minutes')]
        private int $tokenLifetimeMinutes,
    ) {
    }

    /**
     * @throws CompanyDeactivatedException
     * @throws InvalidCredentialsException
     * @throws UserInactiveException
     */
    public function login(string $email, #[\SensitiveParameter] string $password, string $deviceName): AccessTokenData
    {
        $credentials = $this->credentialsRepository->findCredentialsByEmail($this->emailNormalizer->normalizeEmail($email));

        if (
            !$credentials instanceof UserCredentialsData
            || !$this->hasher->check($password, $credentials->passwordHash)
        ) {
            throw new InvalidCredentialsException();
        }

        $user = $credentials->user;

        if (!$user->isActive) {
            throw new UserInactiveException($user->id);
        }

        if (null !== $user->companyId && true === $this->companyRepository->findById($user->companyId)?->isDeactivated) {
            throw new CompanyDeactivatedException($user->companyId);
        }

        $expiresAt = CarbonImmutable::now()->addMinutes($this->tokenLifetimeMinutes);

        return new AccessTokenData(
            token: $this->accessTokenRepository->issue($user->id, $deviceName, $expiresAt),
            expiresAt: $expiresAt,
            user: $user,
        );
    }

    public function logout(AuthUserData $authUser): void
    {
        if (null === $authUser->accessTokenId) {
            return;
        }

        $this->accessTokenRepository->revoke($authUser->id, $authUser->accessTokenId);
    }
}
