<?php

declare(strict_types=1);

namespace App\Core;

use App\Common\Contract\TransactionRunnerInterface;
use Illuminate\Database\ConnectionInterface;

readonly class TransactionRunner implements TransactionRunnerInterface
{
    public function __construct(
        private ConnectionInterface $connection,
    ) {
    }

    public function run(\Closure $work): mixed
    {
        return $this->connection->transaction($work);
    }
}
