<?php

namespace App\Services\Sms;

interface SmsSender
{
    /** @param  string  $phone  998XXXXXXXXX ko'rinishida */
    public function send(string $phone, string $message): void;
}
