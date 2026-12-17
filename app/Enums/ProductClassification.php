<?php

namespace App\Enums;

enum ProductClassification: string
{
    case Stitched = 'stitched';
    case Unstitched = 'unstitched';

    public function label(): string
    {
        return match ($this) {
            self::Stitched => 'Stitched',
            self::Unstitched => 'Unstitched',
        };
    }
}
