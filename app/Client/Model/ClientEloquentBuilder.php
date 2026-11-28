<?php

declare(strict_types=1);

namespace App\Client\Model;

use App\Common\Enum\SortDirection;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<Client>
 */
class ClientEloquentBuilder extends Builder
{
    public function whereCompany(string $companyId): static
    {
        return $this->where('company_id', $companyId);
    }

    public function whereActive(bool $isActive): static
    {
        return $this->where('is_active', $isActive);
    }

    public function whereNameContains(string $search): static
    {
        return $this->whereLike('name', '%'.addcslashes($search, '%_\\').'%');
    }

    public function orderByName(SortDirection $direction): static
    {
        return $this->orderBy('name', $direction->value)->orderBy('id');
    }
}
