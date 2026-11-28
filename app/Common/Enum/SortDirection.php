<?php

declare(strict_types=1);

namespace App\Common\Enum;

enum SortDirection: string
{
    case Asc = 'asc';
    case Desc = 'desc';
}
