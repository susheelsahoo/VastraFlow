<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case InventoryManager = 'inventory_manager';
    case Cashier = 'cashier';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::InventoryManager => 'Inventory Manager',
            self::Cashier => 'Cashier',
        };
    }
}
