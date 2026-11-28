<?php

declare(strict_types=1);

use App\Api\Common\Locale\Middleware\SetLocaleMiddleware;
use App\Api\Common\Transport\Exception\ApiExceptionRenderer;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
    )
    ->withCommands(glob(__DIR__.'/../app/*/Cli') ?: [])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(static fn (): null => null);
        $middleware->api(append: [SetLocaleMiddleware::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(
            fn (Throwable $throwable) => app(ApiExceptionRenderer::class)->renderThrowable($throwable),
        );
    })->create();
