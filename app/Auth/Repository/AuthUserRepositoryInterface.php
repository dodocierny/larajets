<?php

declare(strict_types=1);

namespace App\Auth\Repository;

use App\Auth\Data\AuthUserData;
use Illuminate\Container\Attributes\Bind;

#[Bind(AuthUserRepository::class)]
interface AuthUserRepositoryInterface
{
    public function findAuthenticated(): ?AuthUserData;
}
