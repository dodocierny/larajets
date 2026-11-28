<?php

declare(strict_types=1);

namespace App\User\Cli;

use App\Auth\Exception\PasswordTooShortException;
use App\User\Exception\UserEmailTakenException;
use App\User\Service\UserAdminService;
use Illuminate\Console\Command;

class SuperadminCreateCli extends Command
{
    #[\Override]
    protected $signature = 'app:superadmin:create
        {email : E-mail the superadmin logs in with}
        {name : Display name}
        {--password= : Password; asked for when omitted}';

    #[\Override]
    protected $description = 'Create a superadmin: a user without a company who registers and manages companies';

    public function handle(UserAdminService $userAdminService): int
    {
        $password = $this->option('password') ?? $this->secret('Password');

        if (!\is_string($password)) {
            $this->components->error('A password is required.');

            return self::FAILURE;
        }

        try {
            $user = $userAdminService->createSuperadmin(
                name: (string) $this->argument('name'),
                email: (string) $this->argument('email'),
                password: $password,
            );
        } catch (PasswordTooShortException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        } catch (UserEmailTakenException) {
            $this->components->error('A user with this e-mail already exists.');

            return self::FAILURE;
        }

        $this->components->info(\sprintf('Superadmin %s created (%s).', $user->email, $user->id));

        return self::SUCCESS;
    }
}
