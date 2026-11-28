<?php

declare(strict_types=1);

namespace App\Common\Data;

/**
 * @template TItem
 */
readonly class PageData
{
    /**
     * @param list<TItem> $items
     */
    public function __construct(
        public array $items,
        public int $total,
        public int $page,
        public int $perPage,
    ) {
    }
}
