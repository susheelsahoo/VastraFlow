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
                <div class="product-import-heading">
                    <div class="product-import-mark" aria-hidden="true">XL</div>
                    <div class="flex-grow-1">
                        <span class="dashboard-section-kicker">Catalogue upload</span>
                        <h2 id="product-import-heading" class="h5 fw-bold mb-1">Import products from Excel</h2>
                        <p class="small text-admin-muted mb-0">Upload creates Pending Review products with no stock. Approve products individually when their details are correct.</p>
                    </div>
                    <a href="{{ route('admin.catalogue.index', ['status' => App\Enums\ProductStatus::Draft->value]) }}" class="btn btn-sm btn-outline-secondary">View draft products</a>
                </div>

                <div class="product-import-notes">
                    <span>Category and collection names must already exist.</span>
                    <span>Store quantities are imported as opening stock.</span>
                    <span>Unique barcodes are generated for each variant; print product labels from the review page.</span>
                    <span>Images are added later in the product editor.</span>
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
                        <label for="product_import_file" class="form-label fw-semibold">Excel workbook (.xlsx)</label>
                        <input
                            type="file"
                            id="product_import_file"
                            name="file"
                            accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                            class="form-control @error('file') is-invalid @enderror"
                            required
                        >
                        <div class="form-text">Maximum 10 MB and 500 variant rows. The workbook is validated before products are created.</div>
                        @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-admin-primary">Upload and review</button>
                </form>
            </div>
        </section>

        <aside class="admin-card product-import-guide" aria-labelledby="product-import-guide-heading">
            <div class="card-body p-3 p-lg-4">
                <span class="dashboard-section-kicker">Before you upload</span>
                <h2 id="product-import-guide-heading" class="h5 fw-bold">Prepare your workbook</h2>
                <ol class="product-import-steps">
                    <li><strong>Download the template</strong><span>Use the Products sheet for your upload. The Example sheet shows the expected row format.</span></li>
                    <li><strong>Repeat product details</strong><span>Give each product a Product Code and repeat the same product information on each variant row.</span></li>
                    <li><strong>Check the catalogue values</strong><span>Category and collection names must match existing Admin records. Every variant needs a unique SKU; its barcode is generated automatically.</span></li>
                    <li><strong>Enter store quantities</strong><span>Use whole-number opening quantities for Store 1 and Store 2. Use 0 when there is no stock.</span></li>
                    <li><strong>Approve products individually</strong><span>Approved products move to Draft and receive their listed Store 1 and Store 2 opening stock.</span></li>
                </ol>
                <p class="product-import-atomic-note mb-0">Pending Review products can be removed after an upload mistake. Stock stays at zero until each product is approved; Draft and Published products cannot be deleted.</p>
            </div>
        </aside>
    </div>

    @if ($pendingBatches->isNotEmpty())
        <section class="admin-card card mt-4" aria-labelledby="pending-product-imports-heading">
            <div class="card-header d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                <div>
                    <span class="dashboard-section-kicker">Staged uploads</span>
                    <h2 id="pending-product-imports-heading" class="h5 fw-bold mb-0">Waiting for review</h2>
                </div>
                    <span class="badge text-bg-light">{{ number_format($pendingBatches->count()) }} active batches</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr><th scope="col">Workbook</th><th scope="col">Products</th><th scope="col">Status</th><th scope="col">Uploaded by</th><th scope="col">Uploaded</th><th scope="col" class="text-end">Action</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($pendingBatches as $batch)
                            <tr>
                                <td class="fw-semibold">{{ $batch->original_filename }}</td>
                                <td>{{ number_format($batch->product_count) }}</td>
                                <td><span class="product-review-batch-status is-awaiting">{{ $batch->status->label() }}</span></td>
                                <td>{{ $batch->creator?->name ?? 'Staff account' }}</td>
                                <td>{{ $batch->created_at->format('d M Y, h:i A') }}</td>
                                <td class="text-end"><a href="{{ route('admin.products.import-batches.show', $batch) }}" class="btn btn-sm btn-outline-primary">Review batch</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
