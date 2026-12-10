<?php

namespace App\Enums;

enum Currency: string
{
    case INR = 'INR';
    case SGD = 'SGD';
    case USD = 'USD';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Number of minor units (paise/cents) per 1 major unit.
     */
    public function minorUnitFactor(): int
    {
        return 100;
    }
}
