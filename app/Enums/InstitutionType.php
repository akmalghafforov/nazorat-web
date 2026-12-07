<?php

namespace App\Enums;

enum InstitutionType: string
{
    case PublicMedical = 'public_medical';
    case PrivateMedical = 'private_medical';
    case RetailPharmacy = 'retail_pharmacy';
    case WholesalePharmacy = 'wholesale_pharmacy';

    public function label(): string
    {
        return __('institution_type.'.$this->value);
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
