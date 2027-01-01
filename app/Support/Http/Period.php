<?php

namespace App\Support\Http;

use Illuminate\Support\Carbon;

/** Período dos filtros: uma data sem hora vale o dia inteiro no fuso da organização. */
class Period
{
    /** @return array{0: Carbon, 1: Carbon} início e fim em UTC; sem datas, os últimos 30 dias */
    public static function resolve(?string $from, ?string $to, string $timezone): array
    {
        $parse = function (string $value, bool $end) use ($timezone): Carbon {
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                return Carbon::parse($value)->utc();
            }

            $day = Carbon::parse($value, $timezone);

            return ($end ? $day->endOfDay() : $day->startOfDay())->utc();
        };

        $until = $to !== null ? $parse($to, true) : now();

        return [$from !== null ? $parse($from, false) : $until->copy()->subDays(30), $until];
    }
}
