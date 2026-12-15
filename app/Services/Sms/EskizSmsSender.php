<?php

namespace App\Services\Sms;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Eskiz.uz SMS-shlyuzi (https://documenter.getpostman.com/view/663428/RzfmES4z).
 * Eslatma: Eskiz SMS matnlarini oldindan moderatsiyadan o'tkazadi — matn shabloni
 * Eskiz kabinetida tasdiqlangan bo'lishi kerak.
 */
class EskizSmsSender implements SmsSender
{
    private const TOKEN_CACHE_KEY = 'eskiz.token';

    public function __construct(
        private string $email,
        private string $password,
        private string $from,
        private string $baseUrl = 'https://notify.eskiz.uz/api',
    ) {}

    public function send(string $phone, string $message): void
    {
        $response = $this->sendWith($this->token(), $phone, $message);

        if ($response->status() === 401) {
            Cache::forget(self::TOKEN_CACHE_KEY);
            $response = $this->sendWith($this->token(), $phone, $message);
        }

        if ($response->failed()) {
            throw new RuntimeException('Eskiz SMS yuborilmadi: HTTP '.$response->status().' '.$response->body());
        }
    }

    private function sendWith(string $token, string $phone, string $message): Response
    {
        return $this->http()->withToken($token)->asForm()->post('/message/sms/send', [
            'mobile_phone' => $phone,
            'message' => $message,
            'from' => $this->from,
        ]);
    }

    private function token(): string
    {
        return Cache::remember(self::TOKEN_CACHE_KEY, now()->addDays(25), function () {
            $response = $this->http()->asForm()->post('/auth/login', [
                'email' => $this->email,
                'password' => $this->password,
            ]);

            $token = $response->json('data.token');

            if ($response->failed() || ! is_string($token)) {
                throw new RuntimeException('Eskiz avtorizatsiyasi muvaffaqiyatsiz: HTTP '.$response->status());
            }

            return $token;
        });
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl)->acceptJson()->timeout(15)->retry(2, 500, throw: false);
    }
}
