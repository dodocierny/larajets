<?php

declare(strict_types=1);

namespace App\Api\V1\Client\Service;

use App\Client\Enum\ClientSort;

readonly class ClientSortMapper
{
    public function mapField(string $field): ClientSort
    {
        return match ($field) {
            'name' => ClientSort::Name,
            default => throw new \LogicException(\sprintf('Sort field "%s" passed validation but has no mapping.', $field)),
        };
    }
}
