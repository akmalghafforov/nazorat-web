<?php

namespace App\Enums;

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

    /** @return array<int, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
