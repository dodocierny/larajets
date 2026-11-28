<?php

declare(strict_types=1);

namespace App\Common\Service;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
class AuthorContext
{
    public const string SYSTEM_USER_ID = '00000000000000000000000001';

    private string $authorId = self::SYSTEM_USER_ID;

    public function actAs(string $userId): void
    {
        $this->authorId = $userId;
    }

    /**
     * @template TResult
     *
     * @param \Closure(): TResult $work
     *
     * @return TResult
     */
    public function runAs(string $userId, \Closure $work): mixed
    {
        $previous = $this->authorId;
        $this->authorId = $userId;

        try {
            return $work();
        } finally {
            $this->authorId = $previous;
        }
    }

    public function resolveAuthorId(): string
    {
        return $this->authorId;
    }
}
