<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/** Lokal ishlab chiqish uchun: SMS yubormaydi, matnni logga yozadi. */
class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        Log::info("[SMS → +{$phone}] {$message}");
    }
}
