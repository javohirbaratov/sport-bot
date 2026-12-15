<?php

namespace App\Services;

use App\Models\Participant;
use App\Services\Sms\SmsSender;
use Illuminate\Support\Facades\Hash;

/**
 * SMS orqali telefon raqamni tasdiqlash (TZ 3-bo'lim, 8-qadam).
 */
class PhoneVerification
{
    public const CODE_TTL_MINUTES = 5;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_AFTER_SECONDS = 60;

    public const MAX_SENDS_PER_DAY = 5;

    public function __construct(private SmsSender $sms) {}

    /**
     * @return 'sent'|'too_soon'|'limit'
     */
    public function send(Participant $p): string
    {
        $last = $p->sms_last_sent_at;

        if ($last && $last->diffInSeconds(now()) < self::RESEND_AFTER_SECONDS) {
            return 'too_soon';
        }

        $sentToday = ($last && $last->isAfter(now()->subDay())) ? $p->sms_sent_count : 0;

        if ($sentToday >= self::MAX_SENDS_PER_DAY) {
            return 'limit';
        }

        $code = (string) random_int(10000, 99999);

        $p->forceFill([
            'sms_code_hash' => Hash::make($code),
            'sms_code_expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
            'sms_code_attempts' => 0,
            'sms_sent_count' => $sentToday + 1,
            'sms_last_sent_at' => now(),
        ])->save();

        $this->sms->send($p->phone, "Futbol seleksiya platformasi: tasdiqlash kodingiz {$code}. Kodni hech kimga bermang.");

        return 'sent';
    }

    public function secondsUntilResend(Participant $p): int
    {
        if (! $p->sms_last_sent_at) {
            return 0;
        }

        return max(0, self::RESEND_AFTER_SECONDS - (int) $p->sms_last_sent_at->diffInSeconds(now()));
    }

    /**
     * @return 'ok'|'invalid'|'expired'|'too_many'
     */
    public function verify(Participant $p, string $code): string
    {
        if (! $p->sms_code_hash || ! $p->sms_code_expires_at || $p->sms_code_expires_at->isPast()) {
            return 'expired';
        }

        if ($p->sms_code_attempts >= self::MAX_ATTEMPTS) {
            return 'too_many';
        }

        if (! Hash::check(preg_replace('/\D+/', '', $code), $p->sms_code_hash)) {
            $p->forceFill(['sms_code_attempts' => $p->sms_code_attempts + 1])->save();

            return $p->sms_code_attempts >= self::MAX_ATTEMPTS ? 'too_many' : 'invalid';
        }

        $p->forceFill([
            'sms_code_hash' => null,
            'sms_code_expires_at' => null,
            'sms_code_attempts' => 0,
            'phone_verified_at' => now(),
        ])->save();

        return 'ok';
    }
}
