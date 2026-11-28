<?php

declare(strict_types=1);

namespace App\User\Repository;

use App\Common\Data\PageData;
use App\Common\Enum\Locale;
use App\User\Data\UserCreateData;
use App\User\Data\UserData;
use App\User\Data\UserListCriteria;
use App\User\Data\UserUpdateData;
use App\User\Enum\UserSort;
use App\User\Exception\UserEmailTakenException;
use App\User\Model\User;
use App\User\Model\UserEloquentBuilder;
use Illuminate\Database\UniqueConstraintViolationException;

class UserRepository implements UserRepositoryInterface
{
    public function __construct(
        private readonly UserDataMapper $mapper,
    ) {
    }

    public function create(UserCreateData $data, ?string $companyId, bool $isSuperadmin): UserData
    {
        $user = new User();
        $user->company_id = $companyId;
        $user->name = $data->name;
        $user->email = $data->email;
        $user->password = $data->password;
        $user->locale = $data->locale->value;
        $user->is_active = true;
        $user->is_superadmin = $isSuperadmin;

        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            throw new UserEmailTakenException($data->email);
        }

        $user->syncRoles($data->companyRoles);

        return $this->mapper->mapUser($user);
    }

    public function updateInCompany(string $companyId, string $id, UserUpdateData $data): ?UserData
    {
        $user = User::query()->whereCompany($companyId)->whereKey($id)->first();

        if (!$user instanceof User) {
            return null;
        }

        $user->name = $data->name;
        $user->is_active = $data->isActive;
        $user->save();
        $user->syncRoles($data->companyRoles);

        return $this->mapper->mapUser($user);
    }

    public function updateCompanyRoles(string $id, array $companyRoles): ?UserData
    {
        $user = User::query()->whereHasCompany()->whereKey($id)->first();

        if (!$user instanceof User) {
            return null;
        }

        $user->syncRoles($companyRoles);

        return $this->mapper->mapUser($user);
    }

    public function updateLocale(string $id, Locale $locale): ?UserData
    {
        $user = User::query()->find($id);

        if (!$user instanceof User) {
            return null;
        }

        $user->locale = $locale->value;
        $user->save();

        return $this->mapper->mapUser($user);
    }

    public function findById(string $id): ?UserData
    {
        $user = User::query()->find($id);

        return $user instanceof User ? $this->mapper->mapUser($user) : null;
    }

    public function findInCompany(string $companyId, string $id): ?UserData
    {
        $user = User::query()->whereCompany($companyId)->whereKey($id)->first();

        return $user instanceof User ? $this->mapper->mapUser($user) : null;
    }

    public function paginateInCompany(string $companyId, UserListCriteria $criteria): PageData
    {
        return $this->paginate(User::query()->whereCompany($companyId), $criteria);
    }

    public function paginateAll(UserListCriteria $criteria, ?string $companyId): PageData
    {
        $builder = User::query();

        if (null !== $companyId) {
            $builder->whereCompany($companyId);
        }

        return $this->paginate($builder, $criteria);
    }

    public function existsByEmail(string $email): bool
    {
        return User::query()->whereEmail($email)->exists();
    }

    public function countActiveInCompany(string $companyId): int
    {
        return User::query()->whereCompany($companyId)->whereActive(true)->count();
    }

    /**
     * @return PageData<UserData>
     */
    private function paginate(UserEloquentBuilder $builder, UserListCriteria $criteria): PageData
    {
        $builder->whereNotSystem()->with('roles');

        if (null !== $criteria->search) {
            $builder->whereNameOrEmailContains($criteria->search);
        }

        if (null !== $criteria->isActive) {
            $builder->whereActive($criteria->isActive);
        }

        $builder = match ($criteria->sort) {
            UserSort::Name => $builder->orderByName($criteria->sortDirection),
            UserSort::Email => $builder->orderByEmail($criteria->sortDirection),
        };

        $paginator = $builder->paginate(perPage: $criteria->perPage, page: $criteria->page);

        return new PageData(
            items: array_map($this->mapper->mapUser(...), array_values($paginator->items())),
            total: $paginator->total(),
            page: $paginator->currentPage(),
            perPage: $paginator->perPage(),
        );
    }
}
