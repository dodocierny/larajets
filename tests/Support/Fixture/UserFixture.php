<?php

declare(strict_types=1);

namespace Tests\Support\Fixture;

use App\Company\Model\Company;
use App\User\Enum\CompanyRole;
use App\User\Model\User;

class UserFixture
{
    public const string PASSWORD = 'secret-password';

    private static int $sequence = 0;

    public static function superadmin(): User
    {
        return self::create(null, [], isSuperadmin: true);
    }

    public static function companyUser(Company $company, CompanyRole ...$roles): User
    {
        return self::create($company->id, array_values($roles));
    }

    /**
     * @param list<CompanyRole> $roles
     */
    public static function create(
        ?string $companyId,
        array $roles,
        bool $isSuperadmin = false,
        bool $isActive = true,
        ?string $email = null,
    ): User {
        ++self::$sequence;

        $user = new User();
        $user->company_id = $companyId;
        $user->name = \sprintf('User %d', self::$sequence);
        $user->email = $email ?? \sprintf('user%d@example.test', self::$sequence);
        $user->password = self::PASSWORD;
        $user->locale = 'en';
        $user->is_active = $isActive;
        $user->is_superadmin = $isSuperadmin;
        $user->save();
        $user->syncRoles($roles);

        return $user;
    }
}
