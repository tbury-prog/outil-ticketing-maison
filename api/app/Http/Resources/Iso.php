<?php

namespace App\Http\Resources;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/** Dates au format ISO 8601 en UTC (§ 8.1) : 2026-11-25T09:12:00Z */
final class Iso
{
    public static function date(?DateTimeInterface $date): ?string
    {
        return $date === null ? null : Carbon::instance($date)->utc()->toIso8601ZuluString();
    }
}
