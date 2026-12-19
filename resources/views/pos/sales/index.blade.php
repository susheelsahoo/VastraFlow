@extends('layouts.pos')

@section('title', 'Recent Sales')

@section('content')
    <section class="pos-sales-page" aria-labelledby="posSalesHeading">
        <div class="pos-sales-heading">
            <div>
                <span class="pos-eyebrow">{{ $storeLabel }}</span>
                <h1 id="posSalesHeading">Recent sales</h1>
                <p>Search completed sales, reprint receipts, and review cashier totals.</p>
            </div>
            <a href="{{ route('pos.register', $selectedStoreId ? ['store_id' => $selectedStoreId] : []) }}" class="btn pos-sales-back">Back to checkout</a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger mb-0" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="GET" action="{{ route('pos.sales.index') }}" @class(['pos-sales-filters', 'is-admin' => $staffUser->isAdmin()])>
            <div>
                <label for="salesSearch">Sale, product, SKU, or cashier</label>
                <input id="salesSearch" name="search" type="search" value="{{ $filters['search'] ?? '' }}" class="form-control" maxlength="100" placeholder="Search sales">
            </div>
            <div>
                <label for="salesFrom">From</label>
                <input id="salesFrom" name="from" type="date" value="{{ $filters['from'] }}" class="form-control">
            </div>
            <div>
                <label for="salesTo">To</label>
                <input id="salesTo" name="to" type="date" value="{{ $filters['to'] }}" class="form-control">
            </div>
            @if ($staffUser->isAdmin())
                <div>
                    <label for="salesStore">Store</label>
                    <select id="salesStore" name="store_id" class="form-select">
                        <option value="">All stores</option>
                        @foreach ($stores as $store)
                            <option value="{{ $store->id }}" @selected((string) $selectedStoreId === (string) $store->id)>{{ $store->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="pos-sales-filter-actions">
                <button type="submit" class="btn pos-sales-primary">Apply filters</button>
                <a href="{{ route('pos.sales.index') }}" class="btn pos-sales-back">Today</a>
            </div>
        </form>

        <div class="pos-sales-summary" aria-label="Sales summary">
            <article><span>Completed sales</span><strong>{{ number_format($totalSales) }}</strong></article>
            <article><span>Sales total</span><strong>₹{{ number_format((float) $totalAmount, 2) }}</strong></article>
            <article><span>Scope</span><strong>{{ $storeLabel }}</strong></article>
        </div>

        <section class="pos-sales-card" aria-labelledby="cashierTotalsHeading">
            <div class="pos-sales-card-heading">
                <div>
                    <h2 id="cashierTotalsHeading">Cashier totals</h2>
                    <p>{{ \Illuminate\Support\Carbon::parse($filters['from'])->format('d M Y') }} – {{ \Illuminate\Support\Carbon::parse($filters['to'])->format('d M Y') }}</p>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th scope="col">Cashier</th><th scope="col" class="text-end">Sales</th><th scope="col" class="text-end">Total</th></tr></thead>
                    <tbody>
                        @forelse ($cashierTotals as $cashierTotal)
                            <tr>
                                <th scope="row">{{ $cashierTotal->cashier?->name ?? 'Staff account' }}</th>
                                <td class="text-end">{{ number_format($cashierTotal->sales_count) }}</td>
                                <td class="text-end">₹{{ number_format((float) $cashierTotal->sales_total, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-body-secondary py-4">No completed sales for these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="pos-sales-card" aria-labelledby="salesListHeading">
            <div class="pos-sales-card-heading">
                <div>
                    <h2 id="salesListHeading">Completed transactions</h2>
                    <p>Showing {{ $sales->firstItem() ?? 0 }}–{{ $sales->lastItem() ?? 0 }} of {{ number_format($sales->total()) }}</p>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th scope="col">Sale</th><th scope="col">Date and time</th><th scope="col">Store / cashier</th><th scope="col">Payment</th><th scope="col" class="text-end">Total</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                    <tbody>
                        @forelse ($sales as $sale)
                            <tr>
                                <th scope="row"><a href="{{ route('pos.sales.show', $sale) }}">{{ $sale->sale_number }}</a></th>
                                <td>{{ $sale->completed_at?->format('d M Y, h:i A') }}</td>
                                <td>{{ $sale->store->name }}<small class="d-block text-body-secondary">{{ $sale->cashier->name }}</small></td>
                                <td>{{ $sale->payments->pluck('payment_method')->map(fn (string $method): string => str($method)->upper()->toString())->join(', ') }}</td>
                                <td class="text-end">₹{{ number_format((float) $sale->total, 2) }}</td>
                                <td class="text-end"><a href="{{ route('pos.sales.receipt', $sale) }}" class="btn btn-sm pos-sales-back">Receipt</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-body-secondary py-5">No completed sales match your filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($sales->hasPages())
                <div class="pos-sales-pagination">{{ $sales->links() }}</div>
            @endif
        </section>
    </section>
@endsection
