<?php

declare(strict_types=1);

namespace App\Common\Data;

readonly class ViolationData implements \JsonSerializable
{
    public function __construct(
        public string $message,
        public ?string $field = null,
    ) {
    }

    /**
     * @return array{field?: string, message: string}
     */
    public function jsonSerialize(): array
    {
        if (null === $this->field) {
            return ['message' => $this->message];
        }

        return ['field' => $this->field, 'message' => $this->message];
    }
}
