@extends('layouts.admin')

@section('title', 'Review Product Upload')
@section('page-title', 'Product review')
@section('page-subtitle', 'Check each product and its store quantities, then approve it to add it as a Draft with opening stock.')

@section('page-actions')
    <a href="{{ route('admin.products.import-form') }}" class="btn btn-outline-secondary">All uploads</a>
    <a href="{{ route('admin.catalogue.index') }}" class="btn btn-admin-primary">Product catalogue</a>
@endsection

@section('content')
    <div class="product-review-page">
        <section class="product-review-hero" aria-labelledby="import-batch-summary-heading">
            <div class="product-review-hero-copy">
                <span class="dashboard-section-kicker">Excel upload · Batch #{{ $batch->id }}</span>
                <h2 id="import-batch-summary-heading">{{ $batch->original_filename }}</h2>
                <p>Uploaded by {{ $batch->creator?->name ?? 'Staff account' }} on {{ $batch->created_at->format('d M Y, h:i A') }}. Each product can be approved or removed separately.</p>
                <span @class([
                    'product-review-batch-status',
                    'is-awaiting' => in_array($batch->status, [App\Enums\ProductImportBatchStatus::PendingReview, App\Enums\ProductImportBatchStatus::PartiallyApproved], true),
                    'is-complete' => in_array($batch->status, [App\Enums\ProductImportBatchStatus::Completed, App\Enums\ProductImportBatchStatus::Committed], true),
                    'is-discarded' => $batch->status === App\Enums\ProductImportBatchStatus::Discarded,
                ])>{{ $batch->status->label() }}</span>
            </div>
            <div class="product-review-hero-mark" aria-hidden="true">PR</div>
        </section>

        @if ($errors->any())
            <div class="product-import-errors mt-3" role="alert">
                <strong>This product could not be approved. Its status and stock were left unchanged.</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($isLegacy)
            <section class="product-review-callout is-legacy" aria-label="Prepare earlier upload">
                <div><strong>This upload used the earlier batch review.</strong><span>Prepare it to add products as Pending Review. No stock is recorded until you approve each product.</span></div>
                <form method="POST" action="{{ route('admin.products.import-batches.prepare', $batch) }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-admin-primary">Prepare for product review</button>
                </form>
            </section>
        @endif

        <section class="product-review-metrics" aria-label="Batch approval progress">
            <article class="product-review-metric"><span>Products uploaded</span><strong>{{ number_format($batch->product_count) }}</strong></article>
            <article class="product-review-metric is-pending"><span>Pending Review</span><strong>{{ number_format($pendingCount) }}</strong></article>
            <article class="product-review-metric is-approved"><span>Moved to Draft</span><strong>{{ number_format($approvedCount) }}</strong></article>
        </section>

        @if ($reconciliation)
            <details class="product-review-audit">
                <summary>Import audit and stock reconciliation <span>{{ $reconciliation['status'] }}</span></summary>
                <section class="admin-card card mb-4" aria-labelledby="batch-reconciliation-heading">
                    <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                        <div>
                            <span class="dashboard-section-kicker">Batch audit</span>
                            <h2 id="batch-reconciliation-heading" class="h5 mb-1">Import reconciliation</h2>
                            <p class="text-admin-muted mb-0">Compares imported records and approved opening stock with the batch-linked movement history.</p>
                        </div>
                        <span @class(['badge', 'text-bg-success' => $reconciliation['is_balanced'] && $reconciliation['pending_products'] === 0, 'text-bg-warning' => $reconciliation['pending_products'] > 0, 'text-bg-danger' => ! $reconciliation['is_balanced'] && $reconciliation['pending_products'] === 0])>
                            {{ $reconciliation['status'] }}
                        </span>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-6 col-lg-3"><span class="small text-admin-muted d-block">Products</span><strong>{{ number_format($reconciliation['actual_products']) }} / {{ number_format($reconciliation['expected_products']) }}</strong></div>
                        <div class="col-6 col-lg-3"><span class="small text-admin-muted d-block">Variants</span><strong>{{ number_format($reconciliation['actual_variants']) }} / {{ number_format($reconciliation['expected_variants']) }}</strong></div>
                        <div class="col-6 col-lg-3"><span class="small text-admin-muted d-block">Awaiting approval</span><strong>{{ number_format($reconciliation['pending_products']) }}</strong></div>
                        <div class="col-6 col-lg-3"><span class="small text-admin-muted d-block">Removed before approval</span><strong>{{ number_format($reconciliation['removed_products']) }}</strong></div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Store</th><th class="text-end">Approved stock expected</th><th class="text-end">Opening stock recorded</th><th class="text-end">Difference</th></tr></thead>
                            <tbody>
                                @foreach ($reconciliation['stores'] as $storeReconciliation)
                                    <tr>
                                        <th scope="row">{{ $storeReconciliation['name'] }}</th>
                                        <td class="text-end">{{ number_format($storeReconciliation['expected_approved']) }}</td>
                                        <td class="text-end">{{ number_format($storeReconciliation['recorded']) }}</td>
                                        <td class="text-end">{{ number_format($storeReconciliation['variance']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($reconciliation['pending_products'] > 0)
                        <p class="small text-admin-muted mt-3 mb-0">Stock totals include approved products only. Pending products will be included as each one is approved.</p>
                    @endif
                    </div>
                </section>
            </details>
        @endif

        @if ($pendingCount > 0)
            <section class="product-review-callout" aria-label="Approval instructions">
                <div><strong>Next: review the pending products below.</strong><span>Approval moves a product to Draft and records its Store 1 and Store 2 opening quantities.</span></div>
                <a href="#import-products" class="btn btn-sm btn-admin-primary">Go to products</a>
            </section>
        @endif

        @if ($pendingCount > 0)
            <details class="product-review-batch-actions">
                <summary>Batch actions</summary>
                <div class="product-review-batch-actions-content">
                    <p>Remove every product still awaiting review. Products already approved and moved to Draft will remain.</p>
                    <form method="POST" action="{{ route('admin.products.import-batches.discard', $batch) }}" onsubmit="return confirm('Remove all pending products in this batch? Already approved Draft products will stay in the catalogue.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger">Remove all pending products</button>
                    </form>
                </div>
            </details>
        @endif

        <section id="import-products" class="product-review-list" aria-labelledby="import-products-preview-heading">
            <div class="product-review-list-heading">
                <div><span class="dashboard-section-kicker">Batch products</span><h2 id="import-products-preview-heading">Review and approve</h2></div>
                <span class="small text-admin-muted">Prices include GST · barcodes are generated on upload and can be printed before approval</span>
            </div>

            <div class="d-grid gap-3">
                @foreach (($batch->preview_data['items'] ?? []) as $item)
                    @php
                        $product = $productsById->get($item['product_id'] ?? 0);
                        $isRemoved = ! $isLegacy && ! $isHistorical && ($product === null || $product->trashed());
                        $isPending = ! $isLegacy && ! $isHistorical && ! $isRemoved && $product->status === App\Enums\ProductStatus::PendingReview;
                    @endphp
                    <article id="product-{{ $item['product_id'] ?? 'unknown' }}" class="product-review-card @if ($isRemoved) is-removed @endif">
                        <header class="product-review-card-header">
                            <div class="product-review-product">
                                <span class="product-review-category">{{ $item['category'] }} <span aria-hidden="true">·</span> {{ str($item['classification'])->title() }}</span>
                                <h3>{{ $item['name'] }}</h3>
                                <p>{{ $item['description'] ?: 'No description' }}</p>
                                <span class="product-review-collections">Collections: {{ $item['collections'] !== [] ? implode(', ', $item['collections']) : 'None' }}</span>
                            </div>
                            <div class="product-review-price">
                                <span class="product-import-preview-original">₹{{ number_format((float) $item['original_price'], 2) }}</span>
                                <strong>₹{{ number_format((float) $item['price'], 2) }}</strong>
                                @if ($isLegacy)
                                    <span class="catalogue-status is-pending-review"><i></i>Needs preparation</span>
                                @elseif ($isHistorical)
                                    <span class="catalogue-status is-draft"><i></i>Imported previously</span>
                                @elseif ($isRemoved)
                                    <span class="catalogue-status is-draft"><i></i>Removed</span>
                                @elseif ($isPending)
                                    <span class="catalogue-status is-pending-review"><i></i>Pending Review</span>
                                @else
                                    <span class="catalogue-status is-draft"><i></i>Draft</span>
                                @endif
                            </div>
                        </header>

                        <div class="table-responsive product-review-table-wrap">
                            <table class="table table-sm align-middle mb-0">
                                <thead><tr><th scope="col">Size</th><th scope="col">Colour</th><th scope="col">SKU</th><th scope="col">Barcode</th><th scope="col" class="text-end">Store 1</th><th scope="col" class="text-end">Store 2</th></tr></thead>
                                <tbody>
                                    @foreach ($item['variants'] as $variant)
                                        <tr>
                                            <td>{{ $variant['size'] }}</td>
                                            <td>{{ $variant['colour'] }}</td>
                                            <td><code>{{ $variant['sku'] }}</code></td>
                                            <td><code>{{ $variant['barcode'] }}</code></td>
                                            <td class="text-end">{{ number_format($variant['store_one_quantity']) }}</td>
                                            <td class="text-end">{{ number_format($variant['store_two_quantity']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($isLegacy)
                            <footer class="product-review-approved-note">Prepare this earlier batch to enable individual approval.</footer>
                        @elseif ($isHistorical)
                            <footer class="product-review-approved-note">This batch was imported before product-level review was added. Use the catalogue to manage current products.</footer>
                        @elseif (! $isRemoved)
                            <footer class="product-review-card-actions">
                                @if ($isPending)
                                    <form method="POST" action="{{ route('admin.products.import-batches.products.approve', [$batch, $product]) }}" onsubmit="return confirm('Approve this product? It will move to Draft and its opening stock will be recorded.');">
                                        @csrf
                                        <button type="submit" class="btn btn-admin-primary">Approve &amp; record opening stock</button>
                                    </form>
                                    <a href="{{ route('admin.products.preview', $product) }}" class="btn btn-outline-secondary" target="_blank" rel="noopener">View product</a>
                                    <a href="{{ route('admin.products.import-batches.products.labels', [$batch, $product]) }}" class="btn btn-outline-secondary" target="_blank" rel="noopener">Print labels</a>
                                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Remove this Pending Review product? This will not affect any approved products.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-link text-danger">Remove</button>
                                    </form>
                                @else
                                    <a href="{{ route('admin.products.preview', $product) }}" class="btn btn-outline-secondary" target="_blank" rel="noopener">View product</a>
                                    <span class="product-review-approved-note">Approved. This product is now a Draft and is waiting for catalogue review before publication.</span>
                                @endif
                            </footer>
                        @else
                            <footer class="product-review-approved-note">Removed from review. No opening stock was recorded for this product.</footer>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    </div>
@endsection
