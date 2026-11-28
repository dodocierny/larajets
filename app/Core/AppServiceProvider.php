<?php

declare(strict_types=1);

namespace App\Core;

use App\Common\Contract\TransactionRunnerInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        TransactionRunnerInterface::class => TransactionRunner::class,
    ];
}
