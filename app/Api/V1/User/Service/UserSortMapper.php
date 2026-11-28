<?php

declare(strict_types=1);

namespace App\Api\V1\User\Service;

use App\User\Enum\UserSort;

readonly class UserSortMapper
{
    public function mapField(string $field): UserSort
    {
        return match ($field) {
            'name' => UserSort::Name,
            'email' => UserSort::Email,
            default => throw new \LogicException(\sprintf('Sort field "%s" passed validation but has no mapping.', $field)),
        };
    }
}
