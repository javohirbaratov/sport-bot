<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Faqat lokal sinov uchun: .env dagi DEV_ADMIN_EMAIL / DEV_ADMIN_PASSWORD bilan admin yaratadi.
 * php artisan db:seed --class=DevAdminSeeder
 */
class DevAdminSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction() || ! env('DEV_ADMIN_EMAIL') || ! env('DEV_ADMIN_PASSWORD')) {
            return;
        }

        User::query()->updateOrCreate(
            ['email' => env('DEV_ADMIN_EMAIL')],
            ['name' => 'Test Admin', 'role' => 'super_admin', 'password' => Hash::make(env('DEV_ADMIN_PASSWORD')), 'email_verified_at' => now()],
        );
    }
}
