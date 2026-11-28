<?php

declare(strict_types=1);

namespace App\Company\Model;

use App\Common\Model\HasAuthorColumns;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * @mixin IdeHelperCompany
 */
class Company extends Model
{
    use HasAuthorColumns;
    use HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'registered_at' => 'immutable_datetime',
            'is_readonly' => 'boolean',
            'is_deactivated' => 'boolean',
        ];
    }
}
