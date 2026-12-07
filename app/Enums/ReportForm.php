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

    /** Value columns of a report row that this form uses. */
    public const ALL_VALUE_FIELDS = [
        'opening_qty', 'received_qty', 'used_qty', 'quantity', 'pure_amount', 'pure_unit', 'reason', 'from_country', 'to_country',
    ];

    /** @return list<string> */
    public function valueFields(): array
    {
        return match ($this) {
            self::Usage => ['opening_qty', 'received_qty', 'used_qty'],
            self::Destruction => ['quantity', 'pure_amount', 'pure_unit', 'reason'],
            self::Trade => ['quantity', 'pure_amount', 'pure_unit', 'from_country', 'to_country'],
        };
    }

    /**
     * Validation rules for the value columns of every row.
     *
     * @return array<string, list<string>>
     */
    public function rowRules(): array
    {
        $qty = ['required', 'numeric', 'min:0', 'max:9999999999'];
        $positive = ['required', 'numeric', 'gt:0', 'max:9999999999'];
        $pure = [
            'rows.*.pure_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'rows.*.pure_unit' => ['nullable', 'required_with:rows.*.pure_amount', 'string', 'max:16'],
        ];

        return match ($this) {
            self::Usage => ['rows.*.opening_qty' => $qty, 'rows.*.received_qty' => $qty, 'rows.*.used_qty' => $qty],
            self::Destruction => ['rows.*.quantity' => $positive] + $pure + [
                'rows.*.reason' => ['required', 'string', 'max:500'],
            ],
            self::Trade => ['rows.*.quantity' => $positive] + $pure + [
                'rows.*.from_country' => ['required', 'string', 'max:128'],
                'rows.*.to_country' => ['required', 'string', 'max:128'],
            ],
        };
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
