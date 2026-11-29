<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Creates the first admin from ADMIN_EMAIL / ADMIN_PASSWORD in .env.
     * The master base itself is loaded with: php artisan stigmacult:import-base --open=BR,PT
     */
    public function run(): void
    {
        $email = config('stigmacult.admin.email');
        $password = config('stigmacult.admin.password');

        if (! $email || ! $password) {
            $this->command?->warn('ADMIN_EMAIL / ADMIN_PASSWORD not set in .env: no admin created.');

            return;
        }

        $admin = User::query()->firstOrNew(['email' => $email]);
        $admin->forceFill([
            'name' => $admin->name ?: 'Admin',
            'password' => $password,
            'is_admin' => true,
            'email_verified_at' => $admin->email_verified_at ?? now(),
        ])->save();

        $this->command?->info("Admin ready: {$email}");
    }
}
