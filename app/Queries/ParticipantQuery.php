<?php

namespace App\Queries;

use App\Models\Participant;
use App\Models\User;
use App\Support\BlindIndex;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Ishtirokchilar ro'yxati filtrlari (TZ 5-bo'lim): hudud, maktab, sinf,
 * qidiruv va TOP-reyting bo'yicha saralash. Jadval va eksport bir xil filtrdan foydalanadi.
 */
class ParticipantQuery
{
    /** @return array{region: ?int, school: ?string, grade: ?int, search: ?string, sort: string} */
    public static function filters(Request $request): array
    {
        return [
            'region' => $request->integer('region') ?: null,
            'school' => trim((string) $request->string('school')) ?: null,
            'grade' => $request->integer('grade') ?: null,
            'search' => trim((string) $request->string('search')) ?: null,
            'sort' => in_array($request->string('sort')->toString(), ['score', 'newest', 'id'], true) ? $request->string('sort')->toString() : 'score',
        ];
    }

    /** @param  array{region: ?int, school: ?string, grade: ?int, search: ?string, sort: string}  $f */
    public static function build(array $f, User $viewer): Builder
    {
        $q = Participant::query()
            ->with('region:id,name')
            ->whereNotNull('registered_at')
            ->when($f['region'], fn ($q, $v) => $q->where('region_id', $v))
            ->when($f['school'], fn ($q, $v) => $q->where('school', $v))
            ->when($f['grade'], fn ($q, $v) => $q->where('grade', $v))
            ->when($f['search'], fn ($q, $term) => self::search($q, $term, $viewer));

        return match ($f['sort']) {
            'newest' => $q->latest('registered_at'),
            'id' => $q->orderBy('public_id'),
            default => $q->orderByDesc('total_score')->orderBy('public_id'),
        };
    }

    /**
     * ID raqam (#10001) bo'yicha — hamma adminlar; telefon va F.I.Sh. bo'yicha —
     * faqat bosh admin (aks holda oddiy admin ism orqali ID ni aniqlab olishi mumkin edi).
     */
    private static function search(Builder $q, string $term, User $viewer): void
    {
        if (preg_match('/^#?(\d{5,})$/', $term, $m)) {
            $q->where('public_id', (int) $m[1]);

            return;
        }

        if (! $viewer->canSeePersonalData()) {
            $q->whereRaw('1 = 0');

            return;
        }

        if ($phone = Phone::normalize($term)) {
            $q->where('phone_hash', BlindIndex::hash($phone));

            return;
        }

        $hashes = BlindIndex::forWords([$term]);
        if ($hashes === []) {
            $q->whereRaw('1 = 0');

            return;
        }

        foreach ($hashes as $hash) {
            $q->whereJsonContains('search_hashes', $hash);
        }
    }
}
