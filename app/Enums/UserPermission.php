<?php

namespace App\Enums;

enum UserPermission: string
{
    case ViewCatalogue = 'catalogue.view';
    case ManageCatalogue = 'catalogue.manage';
    case ViewStock = 'stock.view';
    case ManageStock = 'stock.manage';
    case AdjustStock = 'stock.adjust';
    case ImportStock = 'stock.import';
    case UsePointOfSale = 'pos.use';
    case ViewSales = 'sales.view';
    case ApplyDiscounts = 'discounts.apply';
    case CancelSales = 'sales.cancel';
    case ProcessReturns = 'returns.process';
    case ProcessRefunds = 'refunds.process';
    case ManageOrders = 'orders.manage';
    case ViewReports = 'reports.view';
    case ExportReports = 'reports.export';
    case ManageUsers = 'users.manage';
    case ViewCustomers = 'customers.view';
    case ManageCustomers = 'customers.manage';
    case ManageSettings = 'settings.manage';
}
