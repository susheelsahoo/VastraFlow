<?php

namespace App\Enums;

enum InventoryAdjustmentType: string
{
    case Correction = 'correction';
    case Damage = 'damage';

    public function label(): string
    {
        return match ($this) {
            self::Correction => 'Stock correction',
            self::Damage => 'Damaged stock',
        };
    }
}
