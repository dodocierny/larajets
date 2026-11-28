<?php

declare(strict_types=1);

namespace App\Api\Common\Transport\Request;

class QueryBooleanNormalizer
{
    /**
     * @param array<array-key, mixed> $properties
     *
     * @return array<array-key, mixed>
     */
    public static function normalize(array $properties, string ...$keys): array
    {
        foreach ($keys as $key) {
            $properties[$key] = match ($properties[$key] ?? null) {
                'true' => true,
                'false' => false,
                default => $properties[$key] ?? null,
            };
        }

        return $properties;
    }
}
