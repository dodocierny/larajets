<?php

declare(strict_types=1);

namespace App\User\Data;

use App\Common\Enum\SortDirection;
use App\User\Enum\UserSort;

readonly class UserListCriteria
{
    public function __construct(
        public ?string $search = null,
        public ?bool $isActive = null,
        public UserSort $sort = UserSort::Name,
        public SortDirection $sortDirection = SortDirection::Asc,
        public int $page = 1,
        public int $perPage = 25,
    ) {
    }
}
