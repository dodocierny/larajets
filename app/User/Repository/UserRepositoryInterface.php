<?php

declare(strict_types=1);

namespace App\User\Repository;

use App\Common\Data\PageData;
use App\Common\Enum\Locale;
use App\User\Data\UserCreateData;
use App\User\Data\UserData;
use App\User\Data\UserListCriteria;
use App\User\Data\UserUpdateData;
use App\User\Enum\CompanyRole;
use App\User\Exception\UserEmailTakenException;
use Illuminate\Container\Attributes\Bind;

#[Bind(UserRepository::class)]
interface UserRepositoryInterface
{
    /**
     * @throws UserEmailTakenException
     */
    public function create(UserCreateData $data, ?string $companyId, bool $isSuperadmin): UserData;

    public function updateInCompany(string $companyId, string $id, UserUpdateData $data): ?UserData;

    /**
     * @param list<CompanyRole> $companyRoles
     */
    public function updateCompanyRoles(string $id, array $companyRoles): ?UserData;

    public function updateLocale(string $id, Locale $locale): ?UserData;

    public function findById(string $id): ?UserData;

    public function findInCompany(string $companyId, string $id): ?UserData;

    /**
     * @return PageData<UserData>
     */
    public function paginateInCompany(string $companyId, UserListCriteria $criteria): PageData;

    /**
     * @return PageData<UserData>
     */
    public function paginateAll(UserListCriteria $criteria, ?string $companyId): PageData;

    public function existsByEmail(string $email): bool;

    public function countActiveInCompany(string $companyId): int;
}
