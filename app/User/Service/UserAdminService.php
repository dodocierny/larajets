<?php

declare(strict_types=1);

namespace App\User\Service;

use App\Auth\Data\AuthUserData;
use App\Auth\Exception\PasswordTooShortException;
use App\Common\Contract\TransactionRunnerInterface;
use App\Common\Data\PageData;
use App\Common\Exception\AccessDeniedException;
use App\User\Data\UserCreateData;
use App\User\Data\UserData;
use App\User\Data\UserListCriteria;
use App\User\Enum\CompanyRole;
use App\User\Exception\UserEmailTakenException;
use App\User\Exception\UserNotFoundException;
use App\User\Exception\UserWithoutCompanyRoleException;
use App\User\Repository\UserRepositoryInterface;

readonly class UserAdminService
{
    public function __construct(
        private UserRepositoryInterface $repository,
        private UserRegistrar $userRegistrar,
        private UserAuthorization $authorization,
        private TransactionRunnerInterface $transactionRunner,
    ) {
    }

    /**
     * @return PageData<UserData>
     *
     * @throws AccessDeniedException
     */
    public function listAllUsers(AuthUserData $authUser, UserListCriteria $criteria, ?string $companyId = null): PageData
    {
        if (!$this->authorization->canListAll($authUser)) {
            throw new AccessDeniedException($authUser->id, 'list the users of all companies');
        }

        return $this->repository->paginateAll($criteria, $companyId);
    }

    /**
     * @param list<CompanyRole> $companyRoles
     *
     * @throws AccessDeniedException
     * @throws UserNotFoundException
     * @throws UserWithoutCompanyRoleException
     */
    public function changeCompanyRoles(AuthUserData $authUser, string $userId, array $companyRoles): UserData
    {
        if (!$this->authorization->canChangeCompanyRolesInAnyCompany($authUser)) {
            throw new AccessDeniedException($authUser->id, 'change the company roles of any user');
        }

        if ([] === $companyRoles) {
            throw new UserWithoutCompanyRoleException();
        }

        return $this->transactionRunner->run(
            fn (): UserData => $this->repository->updateCompanyRoles($userId, $companyRoles)
                ?? throw new UserNotFoundException($userId),
        );
    }

    /**
     * @throws PasswordTooShortException
     * @throws UserEmailTakenException
     */
    public function createSuperadmin(string $name, string $email, #[\SensitiveParameter] string $password): UserData
    {
        return $this->userRegistrar->registerUser(new UserCreateData($name, $email, $password), null, true);
    }
}
