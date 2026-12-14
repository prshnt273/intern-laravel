<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class EnsureSuperAdmin extends Command
{
    protected $signature = 'app:ensure-super-admin';

    protected $description = 'Create a default super admin user from environment variables if it does not exist';

    public function handle(): int
    {
        $email = trim((string) env('SUPER_ADMIN_EMAIL', ''));
        $password = (string) env('SUPER_ADMIN_PASSWORD', '');
        $name = trim((string) env('SUPER_ADMIN_NAME', 'Super Admin'));

        if ($email === '' || $password === '') {
            $this->info('SUPER_ADMIN_EMAIL or SUPER_ADMIN_PASSWORD not set. Skipping.');

            return self::SUCCESS;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user) {
            $this->info("Super admin already exists: {$email}");

            return self::SUCCESS;
        }

        User::query()->create([
            'name' => $name !== '' ? $name : 'Super Admin',
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'super_admin',
        ]);

        $this->info("Super admin created: {$email}");

        return self::SUCCESS;
    }
}
