<?php

declare(strict_types=1);

namespace App\Api\V1\Documentation\Repository;

use App\Api\V1\Documentation\Data\ApiContractData;
use App\Api\V1\Documentation\Exception\ApiContractUnreadableException;
use Illuminate\Container\Attributes\Bind;

#[Bind(ApiContractRepository::class)]
interface ApiContractRepositoryInterface
{
    /**
     * @throws ApiContractUnreadableException
     */
    public function load(): ApiContractData;
}
