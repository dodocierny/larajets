<?php

declare(strict_types=1);

namespace App\Api\Common\Transport\Enum;

enum ApiStatus: string
{
    case Ok = 'ok';
    case Error = 'error';
}
