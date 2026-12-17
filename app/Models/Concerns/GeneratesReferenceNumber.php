<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait GeneratesReferenceNumber
{
    protected static function bootGeneratesReferenceNumber(): void
    {
        static::creating(function (Model $model): void {
            $column = $model::REFERENCE_COLUMN;
            if (filled($model->getAttribute($column))) {
                return;
            }

            do {
                $reference = $model::REFERENCE_PREFIX.'-'.now()->format('Ymd').'-'.Str::upper(Str::random(8));
            } while ($model::query()->where($column, $reference)->exists());

            $model->setAttribute($column, $reference);
        });
    }
}
