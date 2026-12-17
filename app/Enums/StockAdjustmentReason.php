<?php

namespace App\Enums;

enum StockAdjustmentReason: string
{
    case StockCount = 'stock_count';
    case DataCorrection = 'data_correction';
    case Damaged = 'damaged';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::StockCount => 'Physical stock count',
            self::DataCorrection => 'Data correction',
            self::Damaged => 'Damaged stock',
            self::Other => 'Other approved reason',
        };
    }
}
