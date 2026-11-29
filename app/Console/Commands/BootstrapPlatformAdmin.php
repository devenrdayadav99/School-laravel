<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class BootstrapPlatformAdmin extends Command
{
    protected $signature = 'erp:bootstrap-super-admin {name} {email}';

    protected $description = 'Create or reset the first platform administrator using an emailed password reset link';

    public function handle(): int
    {
        $name = trim((string) $this->argument('name'));
        $email = Str::lower(trim((string) $this->argument('email')));

        if ($name === '' || mb_strlen($name) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Provide a valid name and email address.');

            return self::FAILURE;
        }

        $superAdmin = User::query()
            ->whereHas('platformRoles', fn ($query) => $query->where('roles.slug', 'platform_super_admin'))
            ->first();

        if ($superAdmin !== null && $superAdmin->email !== $email) {
            $this->error('A platform Super Admin already exists.');

            return self::FAILURE;
        }

        if ($superAdmin === null && User::query()->where('email', $email)->exists()) {
            $this->error('That email already belongs to an account. No role was changed.');

            return self::FAILURE;
        }

        if ($superAdmin === null) {
            $role = Role::query()->where('slug', 'platform_super_admin')->first();

            if ($role === null) {
                $this->error('Access-control roles are not seeded. Run the database seeders first.');

                return self::FAILURE;
            }

            $superAdmin = DB::transaction(function () use ($name, $email, $role): User {
                $user = User::query()->create([
                    'name' => $name,
                    'email' => $email,
                    'password' => Str::random(64),
                ]);
                $user->assignRole($role);

                return $user;
            });
        }

        $status = Password::sendResetLink(['email' => $superAdmin->email]);

        if ($status !== Password::RESET_LINK_SENT) {
            $this->error('The account is ready, but Laravel could not send the reset link. Check the mail configuration and retry this command with the same email.');

            return self::FAILURE;
        }

        $this->info("Password setup link sent to {$superAdmin->email}.");

        return self::SUCCESS;
    }
}
