<?php

namespace App\Enums;

enum ProductStatus: string
{
    case PendingReview = 'pending_review';
    case Draft = 'draft';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::PendingReview => 'Pending Review',
            self::Draft => 'Draft',
            self::Published => 'Published',
        };
    }

    /** @return list<self> */
    public static function editableCases(): array
    {
        return [self::Draft, self::Published];
    }
}
