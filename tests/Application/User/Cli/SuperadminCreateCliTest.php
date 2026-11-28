<?php

declare(strict_types=1);

namespace Tests\Application\User\Cli;

use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\Fixture\UserFixture;
use Tests\TestCase;

class SuperadminCreateCliTest extends TestCase
{
    use RefreshDatabase;

    public function testCreatesASuperadminWithoutACompany(): void
    {
        self::assertSame(Command::SUCCESS, Artisan::call('app:superadmin:create', [
            'email' => 'Root@Example.test',
            'name' => 'Root',
            '--password' => 'secret-password',
        ]));

        $this->assertDatabaseHas('users', [
            'email' => 'root@example.test',
            'company_id' => null,
            'is_superadmin' => true,
        ]);
    }

    public function testRefusesATakenEmail(): void
    {
        UserFixture::create(null, [], email: 'root@example.test');

        self::assertSame(Command::FAILURE, Artisan::call('app:superadmin:create', [
            'email' => 'root@example.test',
            'name' => 'Root',
            '--password' => 'secret-password',
        ]));

        $this->assertDatabaseCount('users', 2);
    }

    public function testRefusesAShortPassword(): void
    {
        self::assertSame(Command::FAILURE, Artisan::call('app:superadmin:create', [
            'email' => 'root@example.test',
            'name' => 'Root',
            '--password' => 'short',
        ]));

        $this->assertDatabaseMissing('users', ['email' => 'root@example.test']);
    }
}
