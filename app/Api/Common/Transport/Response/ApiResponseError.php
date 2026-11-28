<?php

declare(strict_types=1);

namespace App\Api\Common\Transport\Response;

use App\Api\Common\Transport\Enum\ApiErrorCode;
use App\Common\Data\ViolationData;

readonly class ApiResponseError implements \JsonSerializable
{
    /**
     * @param list<ViolationData> $violations
     */
    public function __construct(
        public ApiErrorCode $code,
        public string $message,
        public array $violations = [],
    ) {
    }

    /**
     * @return array{code: string, message: string, violations?: list<ViolationData>}
     */
    public function jsonSerialize(): array
    {
        $error = [
            'code' => $this->code->value,
            'message' => $this->message,
        ];

        if ([] !== $this->violations) {
            $error['violations'] = $this->violations;
        }

        return $error;
    }
}
