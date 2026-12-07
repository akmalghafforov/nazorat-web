<?php

namespace App\Enums;

/** Movements recorded in an institution's journal. */
enum OperationType: string
{
    case OpeningBalance = 'opening_balance';
    case Receipt = 'receipt';
    case Dispense = 'dispense';
    case PrescriptionIssued = 'prescription_issued';
    case Destruction = 'destruction';
    case Import = 'import';
    case Export = 'export';

    public function label(): string
    {
        return __('operation_type.'.$this->value);
    }

    /** +1 adds to stock, -1 takes from stock, 0 does not change stock. */
    public function sign(): int
    {
        return match ($this) {
            self::OpeningBalance, self::Receipt, self::Import => 1,
            self::Dispense, self::Destruction, self::Export => -1,
            self::PrescriptionIssued => 0,
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
