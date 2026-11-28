<?php

declare(strict_types=1);

use App\Api\V1\Auth\Controller\AuthController;
use App\Api\V1\Auth\Controller\CurrentUserController;
use App\Api\V1\Client\Controller\ClientController;
use App\Api\V1\Documentation\Controller\DocumentationController;
use App\Api\V1\Status\Controller\StatusController;
use App\Api\V1\User\Controller\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('status', StatusController::class)->name('status');

    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('auth.login');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('auth/me', [CurrentUserController::class, 'getCurrentUser'])->name('auth.me');
        Route::put('auth/me/locale', [CurrentUserController::class, 'changeLocale'])->name('auth.me.locale');
        Route::put('auth/me/password', [CurrentUserController::class, 'changePassword'])->name('auth.me.password');

        Route::get('docs/openapi', [DocumentationController::class, 'getContract'])->name('docs.openapi');

        Route::get('clients', [ClientController::class, 'listClients'])->name('clients.list');
        Route::post('clients', [ClientController::class, 'createClient'])->name('clients.create');
        Route::get('clients/{clientId}', [ClientController::class, 'getClient'])->name('clients.get');
        Route::put('clients/{clientId}', [ClientController::class, 'updateClient'])->name('clients.update');

        Route::get('users', [UserController::class, 'listUsers'])->name('users.list');
        Route::post('users', [UserController::class, 'createUser'])->name('users.create');
        Route::get('users/{userId}', [UserController::class, 'getUser'])->name('users.get');
        Route::put('users/{userId}', [UserController::class, 'updateUser'])->name('users.update');
    });
});
