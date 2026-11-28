<?php

declare(strict_types=1);

namespace App\Api\V1\Status\Response;

readonly class StatusResponse
{
    public function __construct(
        public string $application,
    ) {
    }
}
