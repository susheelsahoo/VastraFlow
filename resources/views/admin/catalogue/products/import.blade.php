@extends('layouts.admin')

@section('title', 'Upload Products')
@section('page-title', 'Upload Products')
@section('page-subtitle', 'Add products, variants, and opening stock from an Excel workbook.')

@section('page-actions')
    <a href="{{ route('admin.products.import-template') }}" class="btn btn-outline-secondary">Download Excel template</a>
    <a href="{{ route('admin.catalogue.index') }}" class="btn btn-admin-primary">Back to products</a>
@endsection

@section('content')
    <div class="product-import-page">
        <section class="admin-card product-import-card" aria-labelledby="product-import-heading">
            <div class="card-body p-3 p-lg-4">
                <div>
                    <span class="dashboard-section-kicker">Catalogue upload</span>
                    <h2 id="product-import-heading" class="h5 fw-bold mb-1">Import products from Excel</h2>
                    <p class="small text-admin-muted mb-0">Choose a completed workbook. Products are checked before upload and wait for your approval before stock is added.</p>
                </div>

                @if ($errors->has('file'))
                    <div class="product-import-errors" role="alert">
                        <strong>No products were imported. Correct the workbook issues and upload it again.</strong>
                        <ul class="mb-0 mt-2">
                            @foreach ($errors->get('file') as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.products.import') }}" enctype="multipart/form-data" class="product-import-form">
                    @csrf
                    <div class="product-import-file-field">
                        <label for="product_import_file" class="form-label fw-semibold">Select workbook</label>
                        <input
                            type="file"
                            id="product_import_file"
                            name="file"
                            accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                            class="form-control @error('file') is-invalid @enderror"
                            required
                        >
                        <div class="form-text">.xlsx only · up to 10 MB and 500 variant rows</div>
                        @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-admin-primary">Upload workbook</button>
                </form>
            </div>
        </section>

        <details class="product-import-guide">
            <summary>Workbook requirements <span>Check this before uploading</span></summary>
            <div class="product-import-guide-content">
                <ol class="product-import-steps">
                    <li><strong>Use the template</strong><span>Fill in the Products sheet. The Example sheet shows the expected row format.</span></li>
                    <li><strong>Repeat product details</strong><span>Give each product a Product Code and repeat its details on every variant row.</span></li>
                    <li><strong>Match catalogue values</strong><span>Category and collection names must already exist. Every variant needs a unique SKU; barcodes are generated automatically.</span></li>
                    <li><strong>Enter opening quantities</strong><span>Use whole numbers for Store 1 and Store 2, including 0 where there is no stock.</span></li>
                </ol>
                <p class="product-import-atomic-note mb-0">Uploaded products stay Pending Review with no stock. Approval moves each product to Draft and records its opening stock. Add images later from the product editor.</p>
            </div>
        </details>
    </div>

    @if ($pendingBatches->isNotEmpty())
        <section class="product-import-queue" aria-labelledby="pending-product-imports-heading">
            <div class="product-import-queue-heading">
                <div>
                    <span class="dashboard-section-kicker">Import queue</span>
                    <h2 id="pending-product-imports-heading" class="h5 fw-bold mb-0">Waiting for review</h2>
                    <p>Open a batch to review its products and record their opening stock.</p>
                </div>
                <span class="product-import-queue-count">{{ number_format($pendingBatches->count()) }} {{ str('batch')->plural($pendingBatches->count()) }}</span>
            </div>
            <div class="product-import-batch-list">
                @foreach ($pendingBatches as $batch)
                    <article class="product-import-batch">
                        <div class="product-import-batch-file">
                            <strong>{{ $batch->original_filename }}</strong>
                            <span>Uploaded by {{ $batch->creator?->name ?? 'Staff account' }} · {{ $batch->created_at->format('d M Y, h:i A') }}</span>
                        </div>
                        <span class="product-review-batch-status is-awaiting">{{ $batch->status->label() }}</span>
                        <span class="product-import-batch-products"><strong>{{ number_format($batch->product_count) }}</strong> products in batch</span>
                        <a href="{{ route('admin.products.import-batches.show', $batch) }}" class="btn btn-sm btn-admin-primary">Review batch</a>
                    </article>
                @endforeach
            </div>
        </section>
    @else
        <section class="product-import-queue product-import-queue-empty" aria-labelledby="pending-product-imports-heading">
            <span class="dashboard-section-kicker">Import queue</span>
            <h2 id="pending-product-imports-heading" class="h5 fw-bold mb-1">Nothing waiting for review</h2>
            <p class="mb-0">New uploads will appear here until their products are approved or removed.</p>
        </section>
    @endif
@endsection
