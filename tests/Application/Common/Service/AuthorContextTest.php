<?php

declare(strict_types=1);

namespace Tests\Application\Common\Service;

use App\Common\Service\AuthorContext;
use Tests\TestCase;

class AuthorContextTest extends TestCase
{
    public function testTheSystemUserIsTheAuthorByDefault(): void
    {
        self::assertSame(AuthorContext::SYSTEM_USER_ID, $this->context()->resolveAuthorId());
    }

    public function testRunAsNamesTheAuthorAndRestoresThePreviousOne(): void
    {
        $context = $this->context();
        $context->actAs('first');

        $during = $context->runAs('second', static fn (): string => $context->resolveAuthorId());

        self::assertSame('second', $during);
        self::assertSame('first', $context->resolveAuthorId());
    }

    public function testRunAsRestoresThePreviousAuthorAfterAFailure(): void
    {
        $context = $this->context();

        try {
            $context->runAs('second', static fn (): never => throw new \RuntimeException('failed'));
        } catch (\RuntimeException) {
            self::assertSame(AuthorContext::SYSTEM_USER_ID, $context->resolveAuthorId());
        }
    }

    public function testTheContextIsSharedWithinOneRequest(): void
    {
        $this->context()->actAs('first');

        self::assertSame('first', $this->context()->resolveAuthorId());
    }

    private function context(): AuthorContext
    {
        return $this->app->make(AuthorContext::class);
    }
}
