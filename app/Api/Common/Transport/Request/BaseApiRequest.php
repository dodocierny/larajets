<?php

declare(strict_types=1);

namespace App\Api\Common\Transport\Request;

use Spatie\LaravelData\Concerns\BaseData;
use Spatie\LaravelData\Concerns\ValidateableData;
use Spatie\LaravelData\Contracts\BaseData as BaseDataContract;
use Spatie\LaravelData\Contracts\ValidateableData as ValidateableDataContract;

/**
 * @implements BaseDataContract<static, mixed, array-key>
 */
abstract readonly class BaseApiRequest implements BaseDataContract, ValidateableDataContract
{
    use BaseData;
    use ValidateableData;
}
