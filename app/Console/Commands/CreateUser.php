<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('app:user:create {role? : User role (super_admin, division_head, permanent, cos, or job_order)}')]
#[Description('Create an administrator, standard user, or mobile API account')]
class CreateUser extends Command
{
    public function handle(AuditLogger $auditLogger): int
    {
        $role = $this->argument('role') ?? $this->choice('Account type', User::ROLES, User::ROLE_SUPER_ADMIN);
        if (! in_array($role, User::ROLES, true)) {
            $this->error('Role must be admin, user, or mobile.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Name'));
        $email = mb_strtolower(trim((string) $this->ask('Email address')));
        if ($name === '' || mb_strlen($name) > 255 || ! filter_var($email, FILTER_VALIDATE_EMAIL) || User::where('email', $email)->exists()) {
            $this->error('Enter a name and a valid email address that is not already registered.');

            return self::FAILURE;
        }

        $password = $this->secret('Password');
        $passwordRules = Validator::make(['password' => $password], [
            'password' => ['required', Password::min(12)->max(72)->letters()->mixedCase()->numbers()->symbols()],
        ]);
        if ($passwordRules->fails() || $password !== $this->secret('Confirm password')) {
            $this->error('Passwords must match and contain 12 to 72 characters, mixed-case letters, a number, and a symbol.');

            return self::FAILURE;
        }

        $user = DB::transaction(function () use ($name, $email, $password, $role, $auditLogger): User {
            $user = User::create(['name' => $name, 'email' => $email, 'password' => $password, 'role' => $role]);
            $auditLogger->record(
                'user.created',
                'user',
                (string) $user->id,
                'Created a user account from the CLI.',
                metadata: ['name' => $user->name, 'email' => $user->email, 'role' => $user->role, 'channel' => 'cli'],
            );

            return $user;
        });
        $this->info("Created {$role} account for {$email}.");

        return self::SUCCESS;
    }
}
