<?php

declare(strict_types=1);

use App\Api\V1\Status\Controller\StatusController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('status', StatusController::class)->name('status');
});
