<?php

namespace App\Enums;

/**
 * The four groups used on every 2026 report form, in form order.
 */
enum SubstanceCategory: string
{
    case Narcotic = 'narcotic';
    case Psychotropic = 'psychotropic';
    case PotentToxic = 'potent_toxic';
    case Precursor = 'precursor';

    public function label(): string
    {
        return __('substance_category.'.$this->value);
    }

    /** Heading exactly as printed on the official Tajik form. */
    public function formHeading(): string
    {
        return match ($this) {
            self::Narcotic => 'ВОСИТАҲОИ НАШЪАДОР',
            self::Psychotropic => 'МОДДАҲОИ ПСИХОТРОПӢ',
            self::PotentToxic => 'МОДДАҲОИ САХТТАЪСИР ВА ЗАҲРНОК',
            self::Precursor => 'ПРЕКУРСОРҲО',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }
}
