<?php

declare(strict_types=1);

namespace App\Api\Common\Locale\Middleware;

use App\Auth\Repository\AuthUserRepositoryInterface;
use App\Common\Enum\Locale;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

readonly class SetLocaleMiddleware
{
    public function __construct(
        private AuthUserRepositoryInterface $authUserRepository,
        private Application $application,
    ) {
    }

    /**
     * @param \Closure(Request): Response $next
     */
    public function handle(Request $request, \Closure $next): Response
    {
        $preferred = (string) $request->getPreferredLanguage(array_column(Locale::cases(), 'value'));
        $locale = $this->authUserRepository->findAuthenticated()->locale ?? Locale::tryFrom($preferred) ?? Locale::En;

        $this->application->setLocale($locale->value);

        return $next($request);
    }
}
