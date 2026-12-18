<?php

namespace App\Queries;

use App\Models\Participant;
use App\Models\User;
use App\Support\BlindIndex;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Ishtirokchilar ro'yxati filtrlari (TZ 5-bo'lim + qo'shimcha takliflar): hudud, mahalla,
 * yosh guruhi, jins, to'garak, nogironlik (faqat bosh admin), maktab, sinf,
 * qidiruv va TOP-reyting bo'yicha saralash. Jadval va eksport bir xil filtrdan foydalanadi.
 */
class ParticipantQuery
{
    /** @return array<string, mixed> */
    public static function filters(Request $request): array
    {
        $bool = fn (string $key) => match ($request->string($key)->toString()) {
            'yes' => 'yes', 'no' => 'no', default => null,
        };

        return [
            'region' => $request->integer('region') ?: null,
            'mahalla' => $request->integer('mahalla') ?: null,
            'age_group' => in_array($request->integer('age_group'), [1, 2, 3, 4], true) ? $request->integer('age_group') : null,
            'gender' => in_array($request->string('gender')->toString(), ['male', 'female'], true) ? $request->string('gender')->toString() : null,
            'club' => $bool('club'),
            'disability' => $request->user()?->canSeePersonalData() ? $bool('disability') : null,
            'school' => trim((string) $request->string('school')) ?: null,
            'grade' => $request->integer('grade') ?: null,
            'search' => trim((string) $request->string('search')) ?: null,
            'sort' => in_array($request->string('sort')->toString(), ['score', 'newest', 'id'], true) ? $request->string('sort')->toString() : 'score',
        ];
    }

    /** @param  array<string, mixed>  $f */
    public static function build(array $f, User $viewer): Builder
    {
        $q = Participant::query()
            ->with('region:id,name')
            ->whereNotNull('registered_at')
            ->when($f['region'], fn ($q, $v) => $q->where('region_id', $v))
            ->when($f['mahalla'] ?? null, fn ($q, $v) => $q->where('mahalla_id', $v))
            ->when($f['age_group'] ?? null, fn ($q, $v) => $q->where('age_group', $v))
            ->when($f['gender'] ?? null, fn ($q, $v) => $q->where('gender', $v))
            ->when($f['club'] ?? null, fn ($q, $v) => $q->where('attends_football_club', $v === 'yes'))
            ->when($viewer->canSeePersonalData() ? ($f['disability'] ?? null) : null, fn ($q, $v) => $q->where('has_disability', $v === 'yes'))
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
