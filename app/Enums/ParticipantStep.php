<?php

namespace App\Enums;

enum ParticipantStep: string
{
    // Ro'yxatdan o'tish (TZ 3-bo'lim, 2–8-qadamlar)
    case FullName = 'full_name';
    case BirthYear = 'birth_year';
    case Region = 'region';
    case Address = 'address';
    case School = 'school';
    case Grade = 'grade';
    case Phone = 'phone';
    case SmsCode = 'sms_code';

    // Ro'yxatdan o'tgandan keyin
    case Menu = 'menu';
    case Appeal = 'appeal';

    public function isRegistration(): bool
    {
        return ! in_array($this, [self::Menu, self::Appeal], true);
    }
}
