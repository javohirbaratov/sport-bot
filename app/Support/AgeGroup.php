<?php

namespace App\Support;

/**
 * Yosh toifalari (qo'shimcha takliflar): sinf bo'yicha 4 guruh.
 */
final class AgeGroup
{
    /** @var array<int, array{0: int, 1: int}> guruh => [birinchi sinf, oxirgi sinf] */
    public const GROUPS = [
        1 => [1, 2],
        2 => [3, 4],
        3 => [5, 6],
        4 => [7, 9],
    ];

    public const MAX_GRADE = 9;

    public static function fromGrade(?int $grade): ?int
    {
        foreach (self::GROUPS as $group => [$from, $to]) {
            if ($grade !== null && $grade >= $from && $grade <= $to) {
                return $group;
            }
        }

        return null;
    }

    public static function label(int $group): string
    {
        [$from, $to] = self::GROUPS[$group];

        return "{$group}-guruh ({$from}–{$to}-sinf)";
    }

    /** @return list<array{value: int, label: string}> */
    public static function options(): array
    {
        return array_map(fn (int $g) => ['value' => $g, 'label' => self::label($g)], array_keys(self::GROUPS));
    }
}
