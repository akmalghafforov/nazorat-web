<?php

namespace App\Enums;

/** The three official 2026 report forms. */
enum ReportForm: string
{
    case Usage = 'usage';
    case Destruction = 'destruction';
    case Trade = 'trade';

    public function label(): string
    {
        return __('report_form.'.$this->value);
    }

    /** Title exactly as on the official form (without the year). */
    public function officialTitle(): string
    {
        return match ($this) {
            self::Usage => 'ОИД БА ИСТИФОДАБАРИИ МАВОДҲОИ ДОРУГИИ НАШЪАДОР, МОДДАҲОИ ПСИХОТРОПӢ, САХТТАЪСИР, ЗАҲРНОК ВА ПРЕКУРСОРҲО АЗ МУАССИСАҲОИ ТАБОБАТИЮ ПЕШГИРӢ ВА МУАССИСАҲОИ ДОРУХОНАГӢ',
            self::Destruction => 'ОИД БА НОБУДСОЗИИ ВОСИТАҲОИ НАШЪАДОР, МОДДАҲОИ ПСИХОТРОПӢ, САХТТАЪСИР, ЗАҲРНОК ВА ПРЕКУРСОРҲО АЗ МУАССИСАҲОИ ТАБОБАТИЮ ПЕШГИРӢ ВА МУАССИСАИ ДОРУХОНАГӢ',
            self::Trade => 'ОИД БА ВОРИДОТ ВА СОДИРОТИ ВОСИТАҲОИ НАШЪАДОР, МОДДАҲОИ ПСИХОТРОПӢ, САХТТАЪСИР, ЗАҲРНОК ВА ПРЕКУРСОРҲО',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
