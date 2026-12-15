<?php

namespace App\Support;

/**
 * Shifrlangan maydonlar bo'yicha aniq qidirish uchun HMAC "ko'r indeks".
 * Bazada faqat hash turadi; qiymatning o'zini hashdan tiklab bo'lmaydi.
 */
class BlindIndex
{
    public static function hash(string $value): string
    {
        return hash_hmac('sha256', self::normalize($value), self::key());
    }

    /**
     * Har bir so'z uchun alohida hash (masalan "Valiyev" bo'yicha topish uchun).
     *
     * @param  array<int, string|null>  $values
     * @return list<string>
     */
    public static function forWords(array $values): array
    {
        $words = preg_split('/\s+/u', self::normalize(implode(' ', array_filter($values)))) ?: [];

        return array_values(array_unique(array_map(
            fn (string $w) => hash_hmac('sha256', $w, self::key()),
            array_filter($words, fn ($w) => mb_strlen($w) >= 2),
        )));
    }

    public static function normalize(string $value): string
    {
        // Lotin va kirill apostroflarini bir xillashtiramiz: o‘ / o' / oʻ → o'
        $value = str_replace(['‘', '’', 'ʻ', 'ʼ', '`', '´'], "'", $value);

        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $value)));
    }

    private static function key(): string
    {
        return 'blind-index|'.config('app.key');
    }
}
