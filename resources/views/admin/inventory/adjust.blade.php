@extends('layouts.admin')

@section('title', 'Manage Inventory')
@section('page-title', 'Manage Inventory')
@section('page-subtitle', $inventory->variant->product->name.' — '.$inventory->variant->size.' / '.$inventory->variant->colour.' at '.$inventory->store->name)

@section('content')
    @include('admin.inventory.partials.navigation')

    <div class="row g-4">
        <div class="col-12 col-xl-4">
            <section class="admin-card card mb-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold">Current balance</h2>
                    <dl class="row mb-0">
                        <dt class="col-7 text-admin-muted fw-normal">On hand</dt><dd class="col-5 text-end fw-semibold">{{ number_format($inventory->quantity_on_hand) }}</dd>
                        <dt class="col-7 text-admin-muted fw-normal">Reserved</dt><dd class="col-5 text-end">{{ number_format($inventory->quantity_reserved) }}</dd>
                        <dt class="col-7 text-admin-muted fw-normal">Available</dt><dd class="col-5 text-end fw-bold">{{ number_format($inventory->availableQuantity()) }}</dd>
                        <dt class="col-7 text-admin-muted fw-normal">Low-stock level</dt><dd class="col-5 text-end">{{ number_format($inventory->reorder_level) }}</dd>
                    </dl>
                </div>
            </section>

            @can('update', $inventory)
                <section class="admin-card card">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold">Low-stock threshold</h2>
                        <form method="POST" action="{{ route('admin.inventory.threshold.update', $inventory) }}">
                            @csrf
                            @method('PUT')
                            <label for="reorder_level" class="form-label fw-semibold">Alert at or below</label>
                            <input type="number" id="reorder_level" name="reorder_level" value="{{ old('reorder_level', $inventory->reorder_level) }}" class="form-control @error('reorder_level') is-invalid @enderror" min="0" max="1000000" required>
                            @error('reorder_level')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <button type="submit" class="btn btn-outline-secondary mt-3">Update threshold</button>
                        </form>
                    </div>
                </section>
            @endcan
        </div>

        <div class="col-12 col-xl-8">
            <section class="admin-card card">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-1">Post stock adjustment</h2>
                    <p class="small text-admin-muted mb-4">Every adjustment creates an immutable movement and audit record. Quantity cannot fall below reserved stock.</p>

                    <form method="POST" action="{{ route('admin.inventory.adjustments.store', $inventory) }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="adjustment_type" class="form-label fw-semibold">Adjustment type</label>
                                <select id="adjustment_type" name="adjustment_type" class="form-select @error('adjustment_type') is-invalid @enderror" required>
                                    @foreach ($adjustmentTypes as $adjustmentType)
                                        <option value="{{ $adjustmentType->value }}" @selected(old('adjustment_type') === $adjustmentType->value)>{{ $adjustmentType->label() }}</option>
                                    @endforeach
                                </select>
                                @error('adjustment_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="direction" class="form-label fw-semibold">Direction</label>
                                <select id="direction" name="direction" class="form-select @error('direction') is-invalid @enderror" required>
                                    @foreach ($directions as $direction)
                                        <option value="{{ $direction->value }}" @selected(old('direction') === $direction->value)>{{ $direction->label() }}</option>
                                    @endforeach
                                </select>
                                @error('direction')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="quantity" class="form-label fw-semibold">Quantity</label>
                                <input type="number" id="quantity" name="quantity" value="{{ old('quantity') }}" class="form-control @error('quantity') is-invalid @enderror" min="1" max="1000000" required>
                                @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="reason_code" class="form-label fw-semibold">Reason</label>
                                <select id="reason_code" name="reason_code" class="form-select @error('reason_code') is-invalid @enderror" required>
                                    <option value="">Select a reason</option>
                                    @foreach ($reasons as $reason)
                                        <option value="{{ $reason->value }}" @selected(old('reason_code') === $reason->value)>{{ $reason->label() }}</option>
                                    @endforeach
                                </select>
                                @error('reason_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label for="note" class="form-label fw-semibold">Adjustment note</label>
                                <textarea id="note" name="note" rows="4" class="form-control @error('note') is-invalid @enderror" maxlength="500" required>{{ old('note') }}</textarea>
                                @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <a href="{{ route('admin.inventory.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-admin-primary">Post adjustment</button>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </div>
@endsection
