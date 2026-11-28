<?php

declare(strict_types=1);

namespace App\Company\Service;

use App\Auth\Data\AuthUserData;
use App\Auth\Exception\PasswordTooShortException;
use App\Common\Contract\TransactionRunnerInterface;
use App\Common\Exception\AccessDeniedException;
use App\Company\Data\CompanyCreateData;
use App\Company\Data\CompanyRegisterData;
use App\Company\Data\RegisteredCompanyData;
use App\Company\Repository\CompanyRepositoryInterface;
use App\User\Data\UserCreateData;
use App\User\Enum\CompanyRole;
use App\User\Exception\UserEmailTakenException;
use App\User\Service\UserRegistrar;
use Carbon\CarbonImmutable;

readonly class CompanyService
{
    public function __construct(
        private CompanyRepositoryInterface $repository,
        private CompanyAuthorization $authorization,
        private UserRegistrar $userRegistrar,
        private TransactionRunnerInterface $transactionRunner,
    ) {
    }

    /**
     * @throws AccessDeniedException
     * @throws PasswordTooShortException
     * @throws UserEmailTakenException
     */
    public function registerCompany(AuthUserData $authUser, CompanyRegisterData $data): RegisteredCompanyData
    {
        if (!$this->authorization->canRegister($authUser)) {
            throw new AccessDeniedException($authUser->id, 'register a company');
        }

        return $this->transactionRunner->run(function () use ($data): RegisteredCompanyData {
            $company = $this->repository->create(new CompanyCreateData(
                name: $data->name,
                registeredAt: CarbonImmutable::now(),
            ));

            $admin = $this->userRegistrar->registerUser(
                new UserCreateData($data->adminName, $data->adminEmail, $data->adminPassword, [CompanyRole::CompanyAdmin]),
                $company->id,
            );

            return new RegisteredCompanyData(company: $company, admin: $admin);
        });
    }
}
