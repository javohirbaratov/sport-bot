<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Admin paneldan o'zgartiriladigan sozlamalar (TZ 5-bo'lim, "Kontent boshqaruvi").
 */
class Settings
{
    /** @var array<string, mixed> */
    public const DEFAULTS = [
        'score_min' => 1,
        'score_max' => 10,
        // Bitta videoni nechta hakam baholaydi (o'rtacha ball shulardan olinadi)
        'judges_per_submission' => 3,
        // Apellyatsiya bo'limida ko'rsatiladigan mas'ul adminlar (@username)
        'contact_usernames' => [],
        'appeal_text' => "Sizni baholagan komissiya faoliyatida adolatsizlik his qildingizmi, marhamat bizga aloqaga chiqing yoki xabar qoldiring, Sizning murojaatingizni 3 ish kunida ko'rib chiqamiz va izoh beramiz.",
        // Kunlik hisobot: soat (HH:MM) va Telegram chat ID (bo'sh — faqat admin paneldagi arxiv)
        'report_time' => '20:00',
        'report_chat_id' => '',
        'welcome_text' => "Maktab o'quvchilari orasidan iqtidorli futbolchilarni saralash platformasiga xush kelibsiz!\n\nRo'yxatdan o'ting, 3 bosqichdagi futbol topshiriqlarini bajarib videoga oling va komissiya bahosini oling.",
    ];

    private const CACHE_KEY = 'settings.all';

    public static function get(string $key): mixed
    {
        return self::all()[$key] ?? null;
    }

    /** @return array<string, mixed> */
    public static function all(): array
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::query()->pluck('value', 'key')->all());

        return array_merge(self::DEFAULTS, $stored);
    }

    /** @param  array<string, mixed>  $values */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            if (array_key_exists($key, self::DEFAULTS)) {
                Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
            }
        }
        Cache::forget(self::CACHE_KEY);
    }

    public static function scoreMin(): int
    {
        return (int) self::get('score_min');
    }

    public static function scoreMax(): int
    {
        return (int) self::get('score_max');
    }

    public static function judgesPerSubmission(): int
    {
        return max(1, (int) self::get('judges_per_submission'));
    }
}
