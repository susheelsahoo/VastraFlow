<?php

namespace App\Actions\Reporting;

use App\Actions\Catalogue\ReconcileProductImportBatch;
use App\Models\ProductImportBatch;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class BuildAdminReport
{
    public const REPORTS = [
        'sales' => 'Sales report',
        'product-sales' => 'Product and variant sales',
        'cashier-totals' => 'Daily cashier totals',
        'current-stock' => 'Current stock by store',
        'low-stock' => 'Low stock',
        'stock-movements' => 'Stock movements and adjustments',
        'online-orders' => 'Online order fulfilment',
        'payments' => 'Payments',
        'returns-refunds' => 'Returns and refunds',
        'import-reconciliation' => 'Opening stock reconciliation',
        'audit-activity' => 'Audit activity',
    ];

    /** @param array<string, mixed> $filters
     * @return array{type:string,title:string,description:string,columns:list<array{key:string,label:string}>,rows:array,summary:array<string,int|float|string>}
     */
    public function handle(array $filters, User $user): array
    {
        $type = $filters['report'] ?? 'sales';
        $rows = match ($type) {
            'sales' => $this->sales($filters, $user),
            'product-sales' => $this->productSales($filters, $user),
            'cashier-totals' => $this->cashierTotals($filters, $user),
            'current-stock' => $this->stock($filters, $user, false),
            'low-stock' => $this->stock($filters, $user, true),
            'stock-movements' => $this->movements($filters, $user),
            'online-orders' => $this->orders($filters, $user),
            'payments' => $this->payments($filters, $user),
            'returns-refunds' => $this->returns($filters, $user),
            'import-reconciliation' => $this->imports($filters, $user),
            'audit-activity' => $this->audit($filters, $user),
            default => collect(),
        };

        $columnKeys = $rows->isNotEmpty() ? array_keys((array) $rows->first()) : $this->columns($type);
        $columns = array_map(fn (string $key): array => ['key' => $key, 'label' => str($key)->replace('_', ' ')->title()->toString()], $columnKeys);

        return [
            'type' => $type,
            'title' => self::REPORTS[$type] ?? self::REPORTS['sales'],
            'description' => $this->description($type),
            'columns' => $columns,
            'rows' => $rows,
            'summary' => ['rows' => $rows->count()],
        ];
    }

    private function sales(array $f, User $u)
    {
        $pos = DB::table('sales')->join('stores', 'stores.id', '=', 'sales.store_id')->join('users', 'users.id', '=', 'sales.cashier_id')
            ->where('sales.status', 'completed')->when($f['from'] ?? null, fn ($q, $d) => $q->whereDate('sales.completed_at', '>=', $d))->when($f['to'] ?? null, fn ($q, $d) => $q->whereDate('sales.completed_at', '<=', $d))->selectRaw("'POS' as channel, sales.sale_number as reference, stores.name as store, users.name as cashier, sales.status, sales.completed_at as date, sales.subtotal, sales.discount_total as discount, sales.tax_total as recorded_tax, sales.total")
            ->when($this->storeId($f, $u), fn ($q, $id) => $q->where('sales.store_id', $id))->when($f['cashier_id'] ?? null, fn ($q, $id) => $q->where('sales.cashier_id', $id));
        $online = DB::table('orders')->leftJoin('stores', 'stores.id', '=', 'orders.store_id')->whereNotIn('orders.status', ['cancelled', 'canceled'])->when($f['from'] ?? null, fn ($q, $d) => $q->whereDate('orders.created_at', '>=', $d))->when($f['to'] ?? null, fn ($q, $d) => $q->whereDate('orders.created_at', '<=', $d))
            ->selectRaw("'Online' as channel, orders.order_number as reference, COALESCE(stores.name, 'Online') as store, null as cashier, orders.status, COALESCE(orders.completed_at, orders.created_at) as date, orders.subtotal, 0 as discount, 0 as recorded_tax, orders.total")
            ->when($this->storeId($f, $u), fn ($q, $id) => $q->where('orders.store_id', $id));
        $query = ($f['channel'] ?? null) === 'pos' ? $pos : (($f['channel'] ?? null) === 'online' ? $online : $pos->unionAll($online));

        return $query->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))->orderByDesc('date')->get();
    }

    private function productSales(array $f, User $u)
    {
        $pos = DB::table('sale_items')->join('sales', 'sales.id', '=', 'sale_items.sale_id')->join('stores', 'stores.id', '=', 'sales.store_id')
            ->where('sales.status', 'completed')->when($f['from'] ?? null, fn ($q, $d) => $q->whereDate('sales.completed_at', '>=', $d))->when($f['to'] ?? null, fn ($q, $d) => $q->whereDate('sales.completed_at', '<=', $d))->selectRaw("'POS' as channel, stores.name as store, sale_items.product_name, sale_items.sku, sale_items.barcode, sale_items.colour, sale_items.size, SUM(sale_items.quantity) as quantity, SUM(sale_items.line_total) as sales_total")
            ->when($this->storeId($f, $u), fn ($q, $id) => $q->where('sales.store_id', $id))->groupBy('channel', 'stores.name', 'sale_items.product_name', 'sale_items.sku', 'sale_items.barcode', 'sale_items.colour', 'sale_items.size');
        $online = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')->leftJoin('stores', 'stores.id', '=', 'orders.store_id')
            ->whereNotIn('orders.status', ['cancelled', 'canceled'])->when($f['from'] ?? null, fn ($q, $d) => $q->whereDate('orders.created_at', '>=', $d))->when($f['to'] ?? null, fn ($q, $d) => $q->whereDate('orders.created_at', '<=', $d))->selectRaw("'Online' as channel, COALESCE(stores.name, 'Online') as store, order_items.product_name, COALESCE(product_variants.sku, '') as sku, COALESCE(product_variants.barcode, '') as barcode, COALESCE(product_variants.colour, '') as colour, COALESCE(product_variants.size, order_items.variant, '') as size, SUM(order_items.quantity) as quantity, SUM(order_items.line_total) as sales_total")
            ->leftJoin('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')->when($this->storeId($f, $u), fn ($q, $id) => $q->where('orders.store_id', $id))->groupBy('channel', 'stores.name', 'order_items.product_name', 'product_variants.sku', 'product_variants.barcode', 'product_variants.colour', 'product_variants.size', 'order_items.variant');
        $q = ($f['channel'] ?? null) === 'pos' ? $pos : (($f['channel'] ?? null) === 'online' ? $online : $pos->unionAll($online));

        return $q->get();
    }

    private function cashierTotals(array $f, User $u)
    {
        return $this->dateRange(DB::table('sales')->join('users', 'users.id', '=', 'sales.cashier_id')->join('stores', 'stores.id', '=', 'sales.store_id')->leftJoinSub(DB::table('payments')->selectRaw('sale_id, GROUP_CONCAT(DISTINCT payment_method) as payment_method')->groupBy('sale_id'), 'sale_payments', 'sale_payments.sale_id', '=', 'sales.id')->where('sales.status', 'completed')
            ->selectRaw("DATE(sales.completed_at) as business_date, stores.name as store, users.name as cashier, COALESCE(sale_payments.payment_method, 'unknown') as payment_method, COUNT(sales.id) as sale_count, SUM(sales.subtotal) as subtotal, SUM(sales.discount_total) as discounts, SUM(sales.tax_total) as recorded_tax, SUM(sales.total) as total")
            ->when($this->storeId($f, $u), fn ($q, $id) => $q->where('sales.store_id', $id))->when($f['cashier_id'] ?? null, fn ($q, $id) => $q->where('sales.cashier_id', $id))->groupBy('business_date', 'stores.name', 'users.name', 'sale_payments.payment_method'), 'sales.completed_at', $f)->orderByDesc('business_date')->get();
    }

    private function stock(array $f, User $u, bool $low)
    {
        return DB::table('inventories')->join('stores', 'stores.id', '=', 'inventories.store_id')->join('product_variants', 'product_variants.id', '=', 'inventories.product_variant_id')->join('products', 'products.id', '=', 'product_variants.product_id')
            ->selectRaw('stores.name as store, products.name as product, product_variants.sku, product_variants.barcode, product_variants.colour, product_variants.size, inventories.quantity_on_hand as on_hand, inventories.quantity_reserved as reserved, (inventories.quantity_on_hand - inventories.quantity_reserved) as available, inventories.reorder_level')
            ->when($this->storeId($f, $u), fn ($q, $id) => $q->where('inventories.store_id', $id))->when($low, fn ($q) => $q->whereRaw('(inventories.quantity_on_hand - inventories.quantity_reserved) <= inventories.reorder_level'))->orderBy('stores.name')->orderBy('products.name')->get();
    }

    private function movements(array $f, User $u)
    {
        return $this->dateRange(DB::table('stock_movements')->join('stores', 'stores.id', '=', 'stock_movements.store_id')->join('product_variants', 'product_variants.id', '=', 'stock_movements.product_variant_id')->join('products', 'products.id', '=', 'product_variants.product_id')->leftJoin('users', 'users.id', '=', 'stock_movements.actor_id')
            ->selectRaw('stock_movements.occurred_at as date, stores.name as store, products.name as product, product_variants.sku, product_variants.size, product_variants.colour, stock_movements.movement_type, stock_movements.quantity_change, stock_movements.quantity_before, stock_movements.quantity_after, stock_movements.reason_code, stock_movements.note, users.name as actor')
            ->when($this->storeId($f, $u), fn ($q, $id) => $q->where('stock_movements.store_id', $id))->when($f['status'] ?? null, fn ($q, $s) => $q->where('stock_movements.movement_type', $s)), 'stock_movements.occurred_at', $f)->orderByDesc('date')->get();
    }

    private function orders(array $f, User $u)
    {
        return $this->dateRange(DB::table('orders')->leftJoin('stores', 'stores.id', '=', 'orders.store_id')->leftJoin('shipments', 'shipments.order_id', '=', 'orders.id')->selectRaw('orders.order_number as reference, orders.status, COALESCE(stores.name, \'Online\') as store, orders.delivery_method, orders.customer_email, orders.created_at as ordered_at, orders.completed_at, shipments.status as shipment_status, shipments.tracking_number, orders.subtotal, orders.total')
            ->when($this->storeId($f, $u), fn ($q, $id) => $q->where('orders.store_id', $id))->when($f['status'] ?? null, fn ($q, $s) => $q->where('orders.status', $s)), 'orders.created_at', $f)->orderByDesc('ordered_at')->get();
    }

    private function payments(array $f, User $u)
    {
        return $this->dateRange(DB::table('payments')->leftJoin('sales', 'sales.id', '=', 'payments.sale_id')->leftJoin('orders', 'orders.id', '=', 'payments.order_id')->leftJoin('stores', fn ($j) => $j->on('stores.id', '=', 'sales.store_id')->orOn('stores.id', '=', 'orders.store_id'))
            ->selectRaw("payments.created_at as date, COALESCE(sales.sale_number, orders.order_number) as reference, COALESCE(stores.name, 'Online') as store, payments.payment_method, payments.provider, payments.provider_reference, payments.status, payments.amount, payments.currency, payments.paid_at, payments.failed_at")
            ->when($this->storeId($f, $u), fn ($q, $id) => $q->where(fn ($inner) => $inner->where('sales.store_id', $id)->orWhere('orders.store_id', $id)))->when($f['status'] ?? null, fn ($q, $s) => $q->where('payments.status', $s)), 'payments.created_at', $f)->orderByDesc('date')->get();
    }

    private function returns(array $f, User $u)
    {
        return $this->dateRange(DB::table('returns')->leftJoin('sales', 'sales.id', '=', 'returns.sale_id')->leftJoin('orders', 'orders.id', '=', 'returns.order_id')->leftJoin('stores', fn ($j) => $j->on('stores.id', '=', 'sales.store_id')->orOn('stores.id', '=', 'orders.store_id'))->leftJoin('refunds', 'refunds.return_id', '=', 'returns.id')
            ->selectRaw("returns.return_number as reference, returns.status, COALESCE(stores.name, 'Online') as store, returns.requested_at, returns.received_at, returns.inspected_at, COUNT(DISTINCT refunds.id) as refund_count, SUM(refunds.amount) as refund_amount, GROUP_CONCAT(DISTINCT refunds.status) as refund_status")
            ->when($this->storeId($f, $u), fn ($q, $id) => $q->where(fn ($inner) => $inner->where('sales.store_id', $id)->orWhere('orders.store_id', $id)))->when($f['status'] ?? null, fn ($q, $s) => $q->where('returns.status', $s))->groupBy('returns.id', 'returns.return_number', 'returns.status', 'stores.name', 'returns.requested_at', 'returns.received_at', 'returns.inspected_at'), 'returns.requested_at', $f)->orderByDesc('requested_at')->get();
    }

    private function imports(array $f, User $u)
    {
        $batches = ProductImportBatch::query()->with('creator')->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s));
        $this->applyDates($batches, 'created_at', $f);
        $rows = collect();
        foreach ($batches->orderByDesc('created_at')->get() as $batch) {
            $rec = app(ReconcileProductImportBatch::class)->handle($batch);
            $storeRows = $rec['stores'] ?? [['name' => 'Unreconciled legacy batch', 'expected_approved' => '', 'recorded' => '', 'variance' => '']];
            foreach ($storeRows as $storeRow) {
                if ($this->storeId($f, $u) && isset($storeRow['store_id']) && (int) $storeRow['store_id'] !== (int) $this->storeId($f, $u)) {
                    continue;
                }
                $rows->push((object) ['date' => $batch->created_at, 'filename' => $batch->original_filename, 'batch_status' => $rec['status'] ?? $batch->status->value, 'store' => $storeRow['name'], 'expected_products' => $rec['expected_products'] ?? $batch->product_count, 'actual_products' => $rec['actual_products'] ?? '', 'expected_variants' => $rec['expected_variants'] ?? $batch->variant_count, 'actual_variants' => $rec['actual_variants'] ?? '', 'expected_opening_units' => $storeRow['expected_approved'], 'recorded_opening_units' => $storeRow['recorded'], 'variance' => $storeRow['variance'], 'pending_products' => $rec['pending_products'] ?? '']);
            }
        }

        return $rows;
    }

    private function audit(array $f, User $u)
    {
        return $this->dateRange(DB::table('audit_logs')->leftJoin('users', 'users.id', '=', 'audit_logs.actor_id')->select('audit_logs.created_at as date', 'users.name as actor', 'audit_logs.event', 'audit_logs.auditable_type as record_type', 'audit_logs.auditable_id as record_id')->when($f['actor_id'] ?? null, fn ($q, $id) => $q->where('audit_logs.actor_id', $id)), 'audit_logs.created_at', $f)->orderByDesc('date')->get();
    }

    private function storeId(array $filters, User $user): ?int
    {
        if (! empty($filters['store_id'])) {
            return (int) $filters['store_id'];
        }
        if (! $user->isAdmin() && $user->role?->value !== 'inventory_manager') {
            return $user->store_id;
        }

        return null;
    }

    private function dateRange(Builder $query, string $column, array $filters, ?string $table = null): Builder
    {
        $this->applyDates($query, $column, $filters);

        return $query;
    }

    private function applyDates(Builder $query, string $column, array $filters): void
    {
        if ($filters['from'] ?? null) {
            $query->whereDate($column, '>=', $filters['from']);
        }
        if ($filters['to'] ?? null) {
            $query->whereDate($column, '<=', $filters['to']);
        }
    }

    private function description(string $type): string
    {
        return match ($type) {
            'sales' => 'Completed POS sales and non-cancelled online orders. Online order totals are order values, not proof of payment settlement.',
            'product-sales' => 'Quantities and line totals from completed POS sales and non-cancelled online orders.',
            'cashier-totals' => 'Completed POS totals grouped by business date, store, cashier, and recorded payment method.',
            'current-stock' => 'On-hand, reserved, and available quantities from current inventory records.',
            'low-stock' => 'Inventory whose available quantity is at or below its reorder level.',
            'stock-movements' => 'Recorded inventory changes, including opening stock, adjustments, damage, and sales.',
            'online-orders' => 'Order and shipment status snapshot; payment settlement is shown separately in Payments.',
            'payments' => 'Payment records and their stored statuses; this is not a processor settlement reconciliation.',
            'returns-refunds' => 'Recorded return workflow and refund records. Empty results mean no return/refund records exist yet.',
            'import-reconciliation' => 'Imported quantities compared with opening stock movements by store. Legacy batches may not have item level reconciliation data.',
            'audit-activity' => 'Actor, event, record type, and timestamp. Sensitive before/after values are excluded.',
            default => '',
        };
    }

    private function columns(string $type): array
    {
        return match ($type) {
            'sales' => ['channel', 'reference', 'store', 'cashier', 'status', 'date', 'subtotal', 'discount', 'recorded_tax', 'total'],
            'product-sales' => ['channel', 'store', 'product_name', 'sku', 'barcode', 'colour', 'size', 'quantity', 'sales_total'],
            'cashier-totals' => ['business_date', 'store', 'cashier', 'payment_method', 'sale_count', 'subtotal', 'discounts', 'recorded_tax', 'total'],
            'current-stock', 'low-stock' => ['store', 'product', 'sku', 'barcode', 'colour', 'size', 'on_hand', 'reserved', 'available', 'reorder_level'],
            'stock-movements' => ['date', 'store', 'product', 'sku', 'size', 'colour', 'movement_type', 'quantity_change', 'quantity_before', 'quantity_after', 'reason_code', 'note', 'actor'],
            'online-orders' => ['reference', 'status', 'store', 'delivery_method', 'customer_email', 'ordered_at', 'completed_at', 'shipment_status', 'tracking_number', 'subtotal', 'total'],
            'payments' => ['date', 'reference', 'store', 'payment_method', 'provider', 'provider_reference', 'status', 'amount', 'currency', 'paid_at', 'failed_at'],
            'returns-refunds' => ['reference', 'status', 'store', 'requested_at', 'received_at', 'inspected_at', 'refund_count', 'refund_amount', 'refund_status'],
            'import-reconciliation' => ['date', 'filename', 'batch_status', 'store', 'expected_products', 'actual_products', 'expected_variants', 'actual_variants', 'expected_opening_units', 'recorded_opening_units', 'variance', 'pending_products'],
            'audit-activity' => ['date', 'actor', 'event', 'record_type', 'record_id'],
            default => [],
        };
    }
}
