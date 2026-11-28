<?php

declare(strict_types=1);

namespace App\Common\Contract;

interface TransactionRunnerInterface
{
    /**
     * @template TResult
     *
     * @param \Closure(): TResult $work
     *
     * @return TResult
     */
    public function run(\Closure $work): mixed;
}
