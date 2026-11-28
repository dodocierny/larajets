<?php

declare(strict_types=1);

namespace App\Client\Data;

use App\Client\Enum\ClientSort;
use App\Common\Enum\SortDirection;

readonly class ClientListCriteria
{
    public function __construct(
        public ?string $search = null,
        public ?bool $isActive = null,
        public ClientSort $sort = ClientSort::Name,
        public SortDirection $sortDirection = SortDirection::Asc,
        public int $page = 1,
        public int $perPage = 25,
    ) {
    }
}
