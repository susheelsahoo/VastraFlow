<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case InventoryManager = 'inventory_manager';
    case CashierStoreOne = 'cashier_store_one';
    case CashierStoreTwo = 'cashier_store_two';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::InventoryManager => 'Inventory Manager',
            self::CashierStoreOne => 'Cashier 1 (Store 1)',
            self::CashierStoreTwo => 'Cashier 2 (Store 2)',
        };
    }

    /** @return list<UserPermission> */
    public function permissions(): array
    {
        return match ($this) {
            self::Admin => UserPermission::cases(),
            self::InventoryManager => [
                UserPermission::ViewCatalogue,
                UserPermission::ManageCatalogue,
                UserPermission::ViewStock,
                UserPermission::ManageStock,
                UserPermission::AdjustStock,
                UserPermission::ImportStock,
                UserPermission::ViewReports,
            ],
            self::CashierStoreOne, self::CashierStoreTwo => [
                UserPermission::UsePointOfSale,
                UserPermission::ViewSales,
            ],
        };
    }

    public function isCashier(): bool
    {
        return in_array($this, [self::CashierStoreOne, self::CashierStoreTwo], true);
    }

    public function requiredStoreCode(): ?string
    {
        return match ($this) {
            self::CashierStoreOne => 'store-1',
            self::CashierStoreTwo => 'store-2',
            default => null,
        };
    }
}
