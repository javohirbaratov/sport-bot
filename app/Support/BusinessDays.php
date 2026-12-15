<?php

namespace App\Support;

use Carbon\CarbonInterface;

class BusinessDays
{
    /** Shanba va yakshanbani hisobga olmay N ish kunini qo'shadi. */
    public static function add(CarbonInterface $from, int $days): CarbonInterface
    {
        $date = $from->copy();
        while ($days > 0) {
            $date = $date->addDay();
            if (! $date->isWeekend()) {
                $days--;
            }
        }

        return $date;
    }
}
