<?php

namespace App\Http\Presenters;

use App\Models\Participant;
use App\Models\User;
use App\Support\Phone;

/**
 * Ishtirokchi ma'lumotlarini rolga qarab ko'rsatadi: shaxsiy ma'lumotlar
 * (F.I.Sh., telefon, manzil, Telegram) faqat bosh adminga ochiladi.
 */
class ParticipantPresenter
{
    /** @return array<string, mixed> */
    public static function row(Participant $p, User $viewer): array
    {
        $personal = $viewer->canSeePersonalData();

        return [
            'id' => $p->id,
            'public_id' => $p->public_id,
            'display_id' => $p->displayId(),
            'full_name' => $personal ? ($p->fullName() ?: null) : null,
            'phone' => $personal && $p->phone ? Phone::format($p->phone) : null,
            'birth_year' => $p->birth_year,
            'region' => $p->region?->name,
            'school' => $p->school,
            'grade' => $p->grade,
            'total_score' => (float) $p->total_score,
            'registered_at' => $p->registered_at?->toIso8601String(),
            'step' => $p->step->value,
        ];
    }

    /** @return array<string, mixed> */
    public static function profile(Participant $p, User $viewer): array
    {
        $personal = $viewer->canSeePersonalData();

        return [
            ...self::row($p, $viewer),
            'last_name' => $personal ? $p->last_name : null,
            'first_name' => $personal ? $p->first_name : null,
            'patronymic' => $personal ? $p->patronymic : null,
            'address' => $personal ? $p->address : null,
            'username' => $personal ? $p->username : null,
            'telegram_id' => $personal ? $p->telegram_id : null,
            'phone_verified_at' => $p->phone_verified_at?->toIso8601String(),
            'created_at' => $p->created_at?->toIso8601String(),
        ];
    }
}
