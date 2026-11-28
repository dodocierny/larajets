<?php

declare(strict_types=1);

namespace App\Api\Common\Transport\Response;

use App\Api\Common\Transport\Enum\ApiStatus;

readonly class ApiResponse implements \JsonSerializable
{
    private function __construct(
        public mixed $data,
        public ?ApiResponseError $error,
        public ApiResponseMetadata $metadata,
    ) {
    }

    public static function ok(mixed $data, ?ApiResponsePagination $pagination = null): self
    {
        return new self($data, null, new ApiResponseMetadata(ApiStatus::Ok, $pagination));
    }

    public static function error(ApiResponseError $error): self
    {
        return new self(null, $error, new ApiResponseMetadata(ApiStatus::Error));
    }

    /**
     * @return array{data?: mixed, error?: ApiResponseError, metadata: ApiResponseMetadata}
     */
    public function jsonSerialize(): array
    {
        if ($this->error instanceof ApiResponseError) {
            return [
                'error' => $this->error,
                'metadata' => $this->metadata,
            ];
        }

        return [
            'data' => $this->data,
            'metadata' => $this->metadata,
        ];
    }
}
