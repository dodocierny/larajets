<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Auth\Data\AuthUserData;
use App\Auth\Exception\PasswordTooShortException;
use App\Common\Exception\AccessDeniedException;
use App\Common\Service\AuthorContext;
use App\Company\Data\CompanyRegisterData;
use App\Company\Service\CompanyService;
use App\User\Enum\CompanyRole;
use App\User\Exception\UserEmailTakenException;
use App\User\Exception\UserNotFoundException;
use App\User\Exception\UserWithoutCompanyRoleException;
use App\User\Repository\UserRepositoryInterface;
use App\User\Service\UserAdminService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    private const string SUPERADMIN_EMAIL = 'superadmin@larajets.test';
    private const string COMPANY_ADMIN_EMAIL = 'admin@demo.larajets.test';
    private const string PASSWORD = 'password';

    /**
     * @throws AccessDeniedException
     * @throws PasswordTooShortException
     * @throws UserEmailTakenException
     * @throws UserNotFoundException
     * @throws UserWithoutCompanyRoleException
     */
    public function run(
        UserRepositoryInterface $userRepository,
        UserAdminService $userAdminService,
        CompanyService $companyService,
        AuthorContext $authorContext,
    ): void {
        if ($userRepository->existsByEmail(self::SUPERADMIN_EMAIL)) {
            return;
        }

        $superadmin = $userAdminService->createSuperadmin('Demo Superadmin', self::SUPERADMIN_EMAIL, self::PASSWORD);

        $authUser = new AuthUserData(
            id: $superadmin->id,
            companyId: $superadmin->companyId,
            isSuperadmin: $superadmin->isSuperadmin,
            companyRoles: $superadmin->companyRoles,
            locale: $superadmin->locale,
        );

        $authorContext->runAs($authUser->id, static function () use ($companyService, $userAdminService, $authUser): void {
            $registration = $companyService->registerCompany($authUser, new CompanyRegisterData(
                name: 'Demo Company',
                adminName: 'Demo Admin',
                adminEmail: self::COMPANY_ADMIN_EMAIL,
                adminPassword: self::PASSWORD,
            ));

            $userAdminService->changeCompanyRoles(
                $authUser,
                $registration->admin->id,
                [CompanyRole::CompanyAdmin, CompanyRole::ApiDocViewer],
            );
        });
    }
}
