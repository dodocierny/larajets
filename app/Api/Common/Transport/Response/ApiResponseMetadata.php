<?php

declare(strict_types=1);

namespace App\Api\Common\Transport\Response;

use App\Api\Common\Transport\Enum\ApiStatus;

readonly class ApiResponseMetadata implements \JsonSerializable
{
    public function __construct(
        public ApiStatus $status,
    ) {
    }

    /**
     * @return array{status: string}
     */
    public function jsonSerialize(): array
    {
        return ['status' => $this->status->value];
    }
}
