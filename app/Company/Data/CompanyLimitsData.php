<?php

declare(strict_types=1);

namespace App\Company\Data;

readonly class CompanyLimitsData
{
    public function __construct(
        public ?int $maxUsers,
        public ?int $maxProjects,
        public ?int $maxTasksPerProject,
        public ?int $maxStorageMb,
    ) {
    }
}
