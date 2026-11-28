<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the single portfolio admin account idempotently without overwriting edits.
     */
    public function run(): void
    {
        $name = (string) config('portfolio.admin.name', 'Zamzam Mohammed');
        $email = strtolower((string) config('portfolio.admin.email', 'zamzammoha100@gmail.com'));
        $password = config('portfolio.admin.password');

        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return;
        }

        if (! is_string($password) || $password === '') {
            if (app()->isProduction()) {
                Log::warning('ADMIN_PASSWORD not set; admin user not created.');

                return;
            }

            $password = Str::password(20);
            $this->command?->warn("Generated local admin password for {$email}: {$password}");
        }

        User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]);
    }
}
