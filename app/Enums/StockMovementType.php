<?php

namespace App\Enums;

enum StockMovementType: string
{
    case OpeningStock = 'opening_stock';
    case Adjustment = 'adjustment';
    case Damage = 'damage';

    public function label(): string
    {
        return match ($this) {
            self::OpeningStock => 'Opening stock',
            self::Adjustment => 'Adjustment',
            self::Damage => 'Damage',
        };
    }
}
