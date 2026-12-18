<?php

namespace App\Reports;

use App\Models\Mahalla;
use App\Models\Participant;
use App\Models\Region;
use App\Support\AgeGroup;
use Carbon\CarbonInterface;

/**
 * Ro'yxatdan o'tganlar statistikasi: tuman/shahar → mahalla → 4 yosh guruhi,
 * o'g'il/qiz bolalar, jami va bugun. Statistika sahifasi va kunlik hisobot shu yerdan oladi.
 */
class RegistrationStats
{
    public const NO_MAHALLA = "(mahalla ko'rsatilmagan)";

    /**
     * @param  bool  $withEmptyMahallas  Hech kim ro'yxatdan o'tmagan mahallalar ham (Excel hisobot uchun)
     * @return array{totals: array<string, mixed>, regions: list<array<string, mixed>>}
     */
    public static function build(?CarbonInterface $day = null, bool $withEmptyMahallas = false): array
    {
        $day ??= now();
        $dayStart = $day->copy()->startOfDay();
        $dayEnd = $day->copy()->endOfDay();

        $rows = Participant::query()
            ->whereNotNull('registered_at')
            ->where('registered_at', '<=', $dayEnd)
            ->selectRaw('region_id, mahalla_name, age_group, gender, count(*) as c, sum(case when registered_at >= ? then 1 else 0 end) as today', [$dayStart])
            ->groupBy('region_id', 'mahalla_name', 'age_group', 'gender')
            ->get();

        $regions = Region::query()->ordered()->get(['id', 'name']);
        $empty = fn (string $name) => ['name' => $name, 'total' => 0, 'today' => 0, 'male' => 0, 'female' => 0, 'groups' => array_fill_keys(array_keys(AgeGroup::GROUPS), 0)];

        $byRegion = [];
        foreach ($regions as $region) {
            $byRegion[$region->id] = $empty($region->name) + ['id' => $region->id, 'mahallas' => []];
        }

        if ($withEmptyMahallas) {
            foreach (Mahalla::query()->active()->orderBy('name')->get(['region_id', 'name']) as $m) {
                if (isset($byRegion[$m->region_id])) {
                    $byRegion[$m->region_id]['mahallas'][$m->name] = $empty($m->name);
                }
            }
        }

        $totals = $empty('Jami');

        foreach ($rows as $row) {
            if (! isset($byRegion[$row->region_id])) {
                continue;
            }
            $mahalla = $row->mahalla_name ?: self::NO_MAHALLA;
            $byRegion[$row->region_id]['mahallas'][$mahalla] ??= $empty($mahalla);

            foreach ([&$totals, &$byRegion[$row->region_id], &$byRegion[$row->region_id]['mahallas'][$mahalla]] as &$bucket) {
                $bucket['total'] += (int) $row->c;
                $bucket['today'] += (int) $row->today;
                if (in_array($row->gender instanceof \BackedEnum ? $row->gender->value : $row->gender, ['male', 'female'], true)) {
                    $bucket[$row->gender instanceof \BackedEnum ? $row->gender->value : $row->gender] += (int) $row->c;
                }
                if ($row->age_group && isset($bucket['groups'][$row->age_group])) {
                    $bucket['groups'][$row->age_group] += (int) $row->c;
                }
            }
            unset($bucket);
        }

        $result = [];
        foreach ($byRegion as $region) {
            $mahallas = array_values($region['mahallas']);
            usort($mahallas, fn ($a, $b) => [$b['total'], $a['name']] <=> [$a['total'], $b['name']]);
            $region['mahallas'] = $mahallas;
            $result[] = $region;
        }

        return ['totals' => $totals, 'regions' => $result];
    }
}
