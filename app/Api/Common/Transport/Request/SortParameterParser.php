<?php

declare(strict_types=1);

namespace App\Api\Common\Transport\Request;

use App\Common\Enum\SortDirection;

readonly class SortParameterParser
{
    private const string DESCENDING_PREFIX = '-';

    public function parseField(string $sort): string
    {
        return ltrim($sort, self::DESCENDING_PREFIX);
    }

    public function parseDirection(string $sort): SortDirection
    {
        return str_starts_with($sort, self::DESCENDING_PREFIX) ? SortDirection::Desc : SortDirection::Asc;
    }
}
