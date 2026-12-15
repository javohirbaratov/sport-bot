<?php

namespace App\Support;

class Phone
{
    /**
     * O'zbekiston raqamini 998XXXXXXXXX ko'rinishiga keltiradi yoki null qaytaradi.
     * Qabul qilinadi: +998 90 123 45 67, 998901234567, 90 123 45 67, 901234567
     */
    public static function normalize(?string $input): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $input);

        if (strlen($digits) === 9) {
            $digits = '998'.$digits;
        }

        return preg_match('/^998\d{9}$/', $digits) ? $digits : null;
    }

    public static function format(string $normalized): string
    {
        return preg_replace('/^(998)(\d{2})(\d{3})(\d{2})(\d{2})$/', '+$1 $2 $3 $4 $5', $normalized) ?? '+'.$normalized;
    }
}
