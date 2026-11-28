<?php

declare(strict_types=1);

namespace App\Auth\Repository;

use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Bind;

#[Bind(AccessTokenRepository::class)]
interface AccessTokenRepositoryInterface
{
    public function issue(string $userId, string $deviceName, CarbonImmutable $expiresAt): string;

    public function revoke(string $userId, int $accessTokenId): void;

    public function revokeAllOfUser(string $userId, ?int $exceptAccessTokenId = null): void;
}
