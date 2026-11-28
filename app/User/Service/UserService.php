<?php

declare(strict_types=1);

namespace App\User\Service;

use App\Auth\Data\AuthUserData;
use App\Auth\Exception\AuthUserWithoutCompanyException;
use App\Auth\Exception\PasswordTooShortException;
use App\Auth\Repository\AccessTokenRepositoryInterface;
use App\Auth\Service\AuthUserCompanyResolver;
use App\Common\Contract\TransactionRunnerInterface;
use App\Common\Data\PageData;
use App\Common\Exception\AccessDeniedException;
use App\Company\Exception\CompanyReadonlyException;
use App\Company\Repository\CompanyRepositoryInterface;
use App\User\Data\UserCreateData;
use App\User\Data\UserData;
use App\User\Data\UserListCriteria;
use App\User\Data\UserUpdateData;
use App\User\Enum\CompanyRole;
use App\User\Exception\UserEmailTakenException;
use App\User\Exception\UserLimitReachedException;
use App\User\Exception\UserNotFoundException;
use App\User\Exception\UserWithoutCompanyRoleException;
use App\User\Repository\UserRepositoryInterface;

readonly class UserService
{
    public function __construct(
        private UserRepositoryInterface $repository,
        private AccessTokenRepositoryInterface $accessTokenRepository,
        private UserRegistrar $userRegistrar,
        private UserAuthorization $authorization,
        private AuthUserCompanyResolver $authUserCompanyResolver,
        private TransactionRunnerInterface $transactionRunner,
        private CompanyRepositoryInterface $companyRepository,
    ) {
    }

    /**
     * @return PageData<UserData>
     *
     * @throws AuthUserWithoutCompanyException
     */
    public function listUsers(AuthUserData $authUser, UserListCriteria $criteria): PageData
    {
        return $this->repository->paginateInCompany($this->authUserCompanyResolver->resolveCompanyIdForRead($authUser), $criteria);
    }

    /**
     * @throws AuthUserWithoutCompanyException
     * @throws UserNotFoundException
     */
    public function getUser(AuthUserData $authUser, string $userId): UserData
    {
        $companyId = $this->authUserCompanyResolver->resolveCompanyIdForRead($authUser);

        return $this->repository->findInCompany($companyId, $userId) ?? throw new UserNotFoundException($userId);
    }

    /**
     * @throws AccessDeniedException
     * @throws AuthUserWithoutCompanyException
     * @throws CompanyReadonlyException
     * @throws PasswordTooShortException
     * @throws UserEmailTakenException
     * @throws UserLimitReachedException
     * @throws UserWithoutCompanyRoleException
     */
    public function createUser(AuthUserData $authUser, UserCreateData $data): UserData
    {
        $companyId = $this->authUserCompanyResolver->resolveCompanyIdForWrite($authUser);

        if (!$this->authorization->canCreate($authUser)) {
            throw new AccessDeniedException($authUser->id, 'create a user');
        }

        if ([] === $data->companyRoles) {
            throw new UserWithoutCompanyRoleException();
        }

        return $this->transactionRunner->run(function () use ($companyId, $data): UserData {
            $this->assertActiveUserFits($companyId, $this->companyRepository->lockLimits($companyId)->maxUsers);

            return $this->userRegistrar->registerUser($data, $companyId);
        });
    }

    /**
     * @throws AccessDeniedException
     * @throws AuthUserWithoutCompanyException
     * @throws CompanyReadonlyException
     * @throws UserLimitReachedException
     * @throws UserNotFoundException
     * @throws UserWithoutCompanyRoleException
     */
    public function updateUser(AuthUserData $authUser, string $userId, UserUpdateData $data): UserData
    {
        $companyId = $this->authUserCompanyResolver->resolveCompanyIdForWrite($authUser);

        if (!$this->authorization->canUpdate($authUser)) {
            throw new AccessDeniedException($authUser->id, 'update a user');
        }

        if ([] === $data->companyRoles) {
            throw new UserWithoutCompanyRoleException();
        }

        $keepsAdministratorAccess = $data->isActive && \in_array(CompanyRole::CompanyAdmin, $data->companyRoles, true);

        if ($userId === $authUser->id && !$keepsAdministratorAccess) {
            throw new AccessDeniedException($authUser->id, 'remove their own administrator access');
        }

        return $this->transactionRunner->run(function () use ($companyId, $userId, $data): UserData {
            $maxUsers = $data->isActive ? $this->companyRepository->lockLimits($companyId)->maxUsers : null;
            $current = $this->repository->findInCompany($companyId, $userId) ?? throw new UserNotFoundException($userId);

            if (!$current->isActive) {
                $this->assertActiveUserFits($companyId, $maxUsers);
            }

            $user = $this->repository->updateInCompany($companyId, $userId, $data)
                ?? throw new UserNotFoundException($userId);

            if (!$user->isActive) {
                $this->accessTokenRepository->revokeAllOfUser($user->id);
            }

            return $user;
        });
    }

    /**
     * @throws UserLimitReachedException
     */
    private function assertActiveUserFits(string $companyId, ?int $maxUsers): void
    {
        if (null !== $maxUsers && $this->repository->countActiveInCompany($companyId) >= $maxUsers) {
            throw new UserLimitReachedException($companyId, $maxUsers);
        }
    }
}
