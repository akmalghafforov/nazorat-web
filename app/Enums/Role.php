<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Inspector = 'inspector';
    case InstitutionHead = 'institution_head';
    case InstitutionOperator = 'institution_operator';

    public function label(): string
    {
        return __('role.'.$this->value);
    }

    public function isInstitutionRole(): bool
    {
        return in_array($this, [self::InstitutionHead, self::InstitutionOperator], true);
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
