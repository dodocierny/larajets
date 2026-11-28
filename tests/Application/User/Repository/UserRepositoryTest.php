<?php

declare(strict_types=1);

namespace Tests\Application\User\Repository;

use App\User\Data\UserCreateData;
use App\User\Exception\UserEmailTakenException;
use App\User\Repository\UserRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Fixture\UserFixture;
use Tests\TestCase;

class UserRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function testAnEmailTakenInTheMeantimeIsReportedAsTaken(): void
    {
        UserFixture::create(null, [], email: 'ada@acme.test');

        $this->expectException(UserEmailTakenException::class);

        $this->app->make(UserRepositoryInterface::class)->create(
            new UserCreateData('Ada', 'ada@acme.test', 'secret-password'),
            null,
            false,
        );
    }
}
