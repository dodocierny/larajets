<?php

declare(strict_types=1);

namespace App\Api\Common\Transport\Response;

readonly class ApiResponsePagination
{
    public function __construct(
        public int $page,
        public int $perPage,
        public int $total,
    ) {
    }
}
