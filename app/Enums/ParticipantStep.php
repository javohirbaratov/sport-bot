<?php

namespace App\Enums;

enum ParticipantStep: string
{
    // Ro'yxatdan o'tish (TZ 3-bo'lim + qo'shimcha takliflar)
    case FullName = 'full_name';
    case BirthYear = 'birth_year';
    case Gender = 'gender';
    case Region = 'region';
    case Mahalla = 'mahalla';
    case MahallaOther = 'mahalla_other';
    case Address = 'address';
    case School = 'school';
    case Grade = 'grade';
    case FootballClub = 'football_club';
    case FootballClubName = 'football_club_name';
    case Disability = 'disability';
    case DisabilityType = 'disability_type';
    case Photo = 'photo';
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
