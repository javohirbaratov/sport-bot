<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

Artisan::command('admin:create', function () {
    $name = text('Ism', default: 'Admin', required: true);
    $email = text('Email', required: true, validate: fn (string $v) => match (true) {
        ! filter_var($v, FILTER_VALIDATE_EMAIL) => "Email noto'g'ri",
        User::query()->where('email', $v)->exists() => 'Bu email band',
        default => null,
    });
    $pass = password('Parol (kamida 8 belgi)', required: true, validate: fn (string $v) => strlen($v) < 8 ? 'Kamida 8 belgi' : null);

    User::query()->create([
        'name' => $name,
        'email' => $email,
        'password' => Hash::make($pass),
        'email_verified_at' => now(),
    ]);

    $this->info("Admin yaratildi: {$email}");
})->purpose('Admin panel uchun foydalanuvchi yaratish');
