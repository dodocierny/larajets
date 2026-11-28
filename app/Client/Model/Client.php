<?php

declare(strict_types=1);

namespace App\Client\Model;

use App\Common\Model\HasAuthorColumns;
use App\Company\Model\Company;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @mixin IdeHelperClient
 */
#[UseEloquentBuilder(ClientEloquentBuilder::class)]
class Client extends Model
{
    use HasAuthorColumns;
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
            'is_active' => 'boolean',
        ];
    }
}
