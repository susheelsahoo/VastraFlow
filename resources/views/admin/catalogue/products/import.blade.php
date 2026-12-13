<div>
    <!-- The only way to do great work is to love what you do. - Steve Jobs -->
</div>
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
                        <p class="small text-admin-muted mb-0">Use one row per size and colour variant. New products stay Draft so you can review them before publishing.</p>
                    </div>
                    <a href="{{ route('admin.catalogue.index', ['status' => App\Enums\ProductStatus::Draft->value]) }}" class="btn btn-sm btn-outline-secondary">View draft products</a>
                </div>

                <div class="product-import-notes">
                    <span>Category and collection names must already exist.</span>
                    <span>Store quantities are imported as opening stock.</span>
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
                        <div class="form-text">Maximum 10 MB and 500 variant rows. The whole file is checked before any products or stock are saved.</div>
                        @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-admin-primary">Upload and import</button>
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
                    <li><strong>Check the catalogue values</strong><span>Category and collection names must match existing Admin records. Every variant needs a unique SKU and barcode.</span></li>
                    <li><strong>Enter store quantities</strong><span>Use whole-number opening quantities for Store 1 and Store 2. Use 0 when there is no stock.</span></li>
                    <li><strong>Review before publishing</strong><span>Imported products are Draft. Add images and review product details before publishing them.</span></li>
                </ol>
                <p class="product-import-atomic-note mb-0">The complete workbook is validated first. If any row has an issue, no products or stock are saved.</p>
            </div>
        </aside>
    </div>
@endsection
