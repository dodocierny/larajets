<?php

declare(strict_types=1);

namespace App\User\Model;

use App\Common\Model\HasAuthorColumns;
use App\Company\Model\Company;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * @mixin IdeHelperUser
 */
#[UseEloquentBuilder(UserEloquentBuilder::class)]
#[Hidden(['password'])]
class User extends Authenticatable
{
    use HasApiTokens;
    use HasAuthorColumns;
    use HasRoles;
    use HasUlids;

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_superadmin' => 'boolean',
            'is_system' => 'boolean',
        ];
    }
}
