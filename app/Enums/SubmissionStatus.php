<?php

namespace App\Enums;

enum SubmissionStatus: string
{
    case Pending = 'pending';   // tekshirilmoqda
    case Scored = 'scored';     // baholangan
    case Returned = 'returned'; // qayta yuklash so'ralgan

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Tekshirilmoqda',
            self::Scored => 'Baholangan',
            self::Returned => 'Qayta yuklash so\'ralgan',
        };
    }
}
