<?php

namespace App\Support;

final class Num
{
    /** Format a decimal for display/printing: no trailing zeros, space thousands, comma decimals. */
    public static function fmt(int|float|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $str = number_format((float) $value, 6, ',', ' ');
        $str = rtrim(rtrim($str, '0'), ',');

        return $str === '-0' ? '0' : $str;
    }

    /** Date as on Tajik forms: «07» декабри 2026 сол. */
    public static function tjDate(?\DateTimeInterface $date): string
    {
        if (! $date) {
            return '«___» ______________ 20___ сол';
        }
        $months = ['январи', 'феврали', 'марти', 'апрели', 'майи', 'июни', 'июли', 'августи', 'сентябри', 'октябри', 'ноябри', 'декабри'];

        return '«'.$date->format('d').'» '.$months[(int) $date->format('n') - 1].' '.$date->format('Y').' сол';
    }
}
