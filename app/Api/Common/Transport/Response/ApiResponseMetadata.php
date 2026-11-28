<?php

declare(strict_types=1);

namespace App\Api\Common\Transport\Response;

use App\Api\Common\Transport\Enum\ApiStatus;

readonly class ApiResponseMetadata implements \JsonSerializable
{
    public function __construct(
        public ApiStatus $status,
        public ?ApiResponsePagination $pagination = null,
    ) {
    }

    /**
     * @return array{status: string, pagination?: ApiResponsePagination}
     */
    public function jsonSerialize(): array
    {
        $metadata = ['status' => $this->status->value];

        if ($this->pagination instanceof ApiResponsePagination) {
            $metadata['pagination'] = $this->pagination;
        }

        return $metadata;
    }
}
