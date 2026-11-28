<?php

declare(strict_types=1);

namespace App\Auth\Repository;

use App\User\Model\User;
use Carbon\CarbonImmutable;

class AccessTokenRepository implements AccessTokenRepositoryInterface
{
    public function issue(string $userId, string $deviceName, CarbonImmutable $expiresAt): string
    {
        $user = User::query()->findOrFail($userId);
        $user->tokens()->where('expires_at', '<', now())->delete();

        return $user->createToken($deviceName, ['*'], $expiresAt)->plainTextToken;
    }

    public function revoke(string $userId, int $accessTokenId): void
    {
        User::query()->findOrFail($userId)->tokens()->whereKey($accessTokenId)->delete();
    }

    public function revokeAllOfUser(string $userId, ?int $exceptAccessTokenId = null): void
    {
        $tokens = User::query()->findOrFail($userId)->tokens();

        if (null !== $exceptAccessTokenId) {
            $tokens->whereKeyNot($exceptAccessTokenId);
        }

        $tokens->delete();
    }
}
