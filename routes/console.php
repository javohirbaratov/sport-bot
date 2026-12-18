<?php

use App\Models\User;
use App\Reports\DailyReportBuilder;
use App\Support\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

Artisan::command('admin:create', function () {
    $name = text('Ism', default: 'Admin', required: true);
    $email = text('Email', required: true, validate: fn (string $v) => match (true) {
        ! filter_var($v, FILTER_VALIDATE_EMAIL) => "Email noto'g'ri",
        User::query()->where('email', $v)->exists() => 'Bu email band',
        default => null,
    });
    $role = select('Rol', [
        'super_admin' => "Bosh admin (ishtirokchilarning F.I.Sh. va shaxsiy ma'lumotlarini ko'radi)",
        'admin' => "Admin (faqat ID raqamlarni ko'radi)",
    ]);
    $pass = password('Parol (kamida 8 belgi)', required: true, validate: fn (string $v) => strlen($v) < 8 ? 'Kamida 8 belgi' : null);

    User::query()->create([
        'name' => $name,
        'email' => $email,
        'role' => $role,
        'password' => Hash::make($pass),
        'email_verified_at' => now(),
    ]);

    $this->info("Admin yaratildi: {$email}. Birinchi kirishda 2FA (Google Authenticator) sozlanadi.");
})->purpose('Admin panel uchun foydalanuvchi yaratish');

Artisan::command('admin:reset-2fa {email}', function (string $email) {
    $user = User::query()->where('email', $email)->first();

    if ($user === null) {
        $this->error('Bunday admin topilmadi.');

        return 1;
    }

    $user->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
    $this->info("{$email}: 2FA o'chirildi. Keyingi kirishda qayta sozlanadi.");

    return 0;
})->purpose('Telefonini yo\'qotgan admin uchun 2FA ni qayta sozlash');

Artisan::command('reports:daily {--date= : Sana (YYYY-MM-DD), standart — bugun} {--no-send : Telegram\'ga yubormaslik}', function (DailyReportBuilder $builder) {
    $day = $this->option('date') ? Carbon::parse($this->option('date')) : now();
    $report = $builder->build($day);
    $this->info("Hisobot tayyor: {$report->file_path} (jami {$report->totals['total']} ta)");

    if (! $this->option('no-send')) {
        $this->line($builder->send($report) ? "Telegram'ga yuborildi." : "Telegram'ga yuborilmadi (chat sozlanmagan yoki xato).");
    }
})->purpose('Kunlik statistika hisobotini tayyorlash va yuborish');

// Har kuni sozlamalardagi soatda (standart 20:00). Serverda: * * * * * php artisan schedule:run
Schedule::command('reports:daily')
    ->dailyAt(rescue(fn () => (string) Settings::get('report_time'), '20:00', false) ?: '20:00')
    ->withoutOverlapping();
