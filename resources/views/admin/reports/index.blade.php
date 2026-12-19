@extends('layouts.admin')

@section('title', $report['title'])
@section('page-title', 'Reports')
@section('page-subtitle', 'Review sales, stock, fulfilment, payments, and operational activity.')

@section('content')
    <section class="admin-card card mb-4">
        <div class="card-body p-3 p-lg-4">
            <form method="GET" action="{{ route('admin.reports.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-4 col-xl-3">
                    <label class="form-label fw-semibold" for="report">Report</label>
                    <select class="form-select" id="report" name="report">
                        @foreach ($reportTypes as $key => $label)
                            <option value="{{ $key }}" @selected($filters['report'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <label class="form-label fw-semibold" for="from">From</label>
                    <input class="form-control" type="date" id="from" name="from" value="{{ $filters['from'] }}">
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <label class="form-label fw-semibold" for="to">To</label>
                    <input class="form-control" type="date" id="to" name="to" value="{{ $filters['to'] }}">
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <label class="form-label fw-semibold" for="store_id">Store</label>
                    <select class="form-select" id="store_id" name="store_id">
                        <option value="">All accessible stores</option>
                        @foreach ($stores as $store)
                            @if (auth()->user()->canAccessStore($store))
                                <option value="{{ $store->id }}" @selected((string) ($filters['store_id'] ?? '') === (string) $store->id)>{{ $store->name }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <label class="form-label fw-semibold" for="status">Status / movement type</label>
                    <input class="form-control" type="text" id="status" name="status" value="{{ $filters['status'] ?? '' }}" maxlength="40" placeholder="Any">
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <label class="form-label fw-semibold" for="channel">Channel</label>
                    <select class="form-select" id="channel" name="channel">
                        <option value="">All channels</option>
                        <option value="pos" @selected(($filters['channel'] ?? '') === 'pos')>POS</option>
                        <option value="online" @selected(($filters['channel'] ?? '') === 'online')>Online</option>
                    </select>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <label class="form-label fw-semibold" for="cashier_id">Cashier</label>
                    <select class="form-select" id="cashier_id" name="cashier_id">
                        <option value="">All cashiers</option>
                        @foreach ($cashiers as $cashier)
                            <option value="{{ $cashier->id }}" @selected((string) ($filters['cashier_id'] ?? '') === (string) $cashier->id)>{{ $cashier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 d-flex flex-wrap gap-2">
                    <button class="btn btn-admin-primary" type="submit">Apply filters</button>
                    <a class="btn btn-outline-secondary" href="{{ route('admin.reports.index', ['report' => $filters['report']]) }}">Reset dates</a>
                    @if ($canExport)
                        <a class="btn btn-outline-primary ms-md-auto" href="{{ route('admin.reports.export', request()->query()) }}">Export CSV</a>
                    @endif
                </div>
            </form>
        </div>
    </section>

    <section class="admin-card card">
        <header class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 p-3 p-lg-4 border-bottom">
            <div>
                <h2 class="h5 fw-bold mb-1">{{ $report['title'] }}</h2>
                <p class="small text-admin-muted mb-0">{{ $report['description'] }}</p>
            </div>
            <span class="badge text-bg-light">{{ number_format($report['rows']->total()) }} rows</span>
        </header>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr>@foreach ($report['columns'] as $column)<th scope="col">{{ $column['label'] }}</th>@endforeach</tr></thead>
                <tbody>
                    @forelse ($report['rows'] as $row)
                        <tr>
                            @foreach ($report['columns'] as $column)
                                @php($value = data_get($row, $column['key']))
                                <td>{{ $value instanceof \DateTimeInterface ? $value->format('d M Y H:i') : ($value === null || $value === '' ? '—' : $value) }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ max(1, count($report['columns'])) }}" class="text-center text-admin-muted py-5">No records match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($report['rows']->hasPages())
            <div class="p-3">{{ $report['rows']->links() }}</div>
        @endif
    </section>
@endsection
