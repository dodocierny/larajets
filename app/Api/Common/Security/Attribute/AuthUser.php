<?php

declare(strict_types=1);

namespace App\Api\Common\Security\Attribute;

use App\Auth\Data\AuthUserData;
use App\Auth\Repository\AuthUserRepositoryInterface;
use App\Common\Service\AuthorContext;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Container\ContextualAttribute;

#[\Attribute(\Attribute::TARGET_PARAMETER)]
class AuthUser implements ContextualAttribute
{
    /**
     * @throws AuthenticationException
     * @throws BindingResolutionException
     */
    public static function resolve(self $attribute, Container $container): AuthUserData
    {
        $authUser = $container->make(AuthUserRepositoryInterface::class)->findAuthenticated()
            ?? throw new AuthenticationException();

        $container->make(AuthorContext::class)->actAs($authUser->id);

        return $authUser;
    }
}
