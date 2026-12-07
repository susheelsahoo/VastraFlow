<?php

namespace App\Enums;

enum StockAdjustmentDirection: string
{
    case Add = 'add';
    case Remove = 'remove';

    public function label(): string
    {
        return match ($this) {
            self::Add => 'Increase stock',
            self::Remove => 'Decrease stock',
        };
    }
}
