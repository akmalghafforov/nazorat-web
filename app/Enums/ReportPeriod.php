<?php

namespace App\Enums;

use Illuminate\Support\Carbon;

/** Reporting periods, cumulative from 1 January. */
enum ReportPeriod: int
{
    case Q1 = 3;
    case H1 = 6;
    case M9 = 9;
    case Year = 12;

    public function label(): string
    {
        return __('report_period.'.$this->value);
    }

    /** Text printed in the "Давра" field of the form. */
    public function formText(): string
    {
        return match ($this) {
            self::Q1 => '3 моҳ (январ – март)',
            self::H1 => '6 моҳ (январ – июн)',
            self::M9 => '9 моҳ (январ – сентябр)',
            self::Year => '12 моҳ (январ – декабр)',
        };
    }

    /**
     * The most recent period that has ended, i.e. the one institutions are reporting on now.
     *
     * @return array{0: int, 1: self} year and period
     */
    public static function current(?\DateTimeInterface $today = null): array
    {
        $today = Carbon::instance($today ?? now());
        $month = $today->month;

        return match (true) {
            $month <= 3 => [$today->year - 1, self::Year],
            $month <= 6 => [$today->year, self::Q1],
            $month <= 9 => [$today->year, self::H1],
            default => [$today->year, self::M9],
        };
    }

    /** @return array<int, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
