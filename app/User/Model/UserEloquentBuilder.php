<?php

declare(strict_types=1);

namespace App\User\Model;

use App\Common\Enum\SortDirection;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<User>
 */
class UserEloquentBuilder extends Builder
{
    public function whereEmail(string $email): static
    {
        return $this->where('email', $email);
    }

    public function whereCompany(string $companyId): static
    {
        return $this->where('company_id', $companyId);
    }

    public function whereHasCompany(): static
    {
        return $this->whereNotNull('company_id');
    }

    public function whereNotSystem(): static
    {
        return $this->where('is_system', false);
    }

    public function whereActive(bool $isActive): static
    {
        return $this->where('is_active', $isActive);
    }

    public function whereNameOrEmailContains(string $search): static
    {
        $pattern = '%'.addcslashes($search, '%_\\').'%';

        return $this->where(static function (Builder $builder) use ($pattern): void {
            $builder->whereLike('name', $pattern)->orWhereLike('email', $pattern);
        });
    }

    public function orderByName(SortDirection $direction): static
    {
        return $this->orderBy('name', $direction->value)->orderBy('id');
    }

    public function orderByEmail(SortDirection $direction): static
    {
        return $this->orderBy('email', $direction->value);
    }
}
