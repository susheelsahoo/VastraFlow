<?php

namespace App\Http\Requests\Pos;

use App\Enums\UserRole;
use App\Http\Requests\Admin\LoginRequest;
use App\Models\Store;
use Illuminate\Database\Eloquent\Builder;

class PosLoginRequest extends LoginRequest
{
    protected function constrainStaffQuery(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            $query->where('role', UserRole::Admin->value)
                ->orWhere(function (Builder $query): void {
                    $query->where('role', UserRole::CashierStoreOne->value)
                        ->whereHas('store', fn (Builder $query) => $query
                            ->where('code', Store::STORE_ONE_CODE)
                            ->where('is_active', true));
                })
                ->orWhere(function (Builder $query): void {
                    $query->where('role', UserRole::CashierStoreTwo->value)
                        ->whereHas('store', fn (Builder $query) => $query
                            ->where('code', Store::STORE_TWO_CODE)
                            ->where('is_active', true));
                });
        });
    }

    protected function authenticationErrorMessage(): string
    {
        return 'The provided credentials do not match an active POS account.';
    }
}
