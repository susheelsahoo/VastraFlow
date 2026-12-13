<?php

namespace App\Enums;

enum ProductImportBatchStatus: string
{
    case PendingReview = 'pending_review';
    case PartiallyApproved = 'partially_approved';
    case Completed = 'completed';
    case Committed = 'committed';
    case Discarded = 'discarded';

    public function label(): string
    {
        return match ($this) {
            self::PendingReview => 'Waiting for review',
            self::PartiallyApproved => 'Partially approved',
            self::Completed => 'Completed',
            self::Committed => 'Committed',
            self::Discarded => 'Discarded',
        };
    }
}
