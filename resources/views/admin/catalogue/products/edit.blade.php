@extends('layouts.admin')

@section('title', 'Edit Product')
@section('page-title', 'Edit Product')
@section('page-subtitle', 'Update product details, storefront visibility, images, variants, and store quantities.')

@section('page-actions')
    <a href="{{ route('admin.products.preview', $product) }}" class="btn btn-outline-secondary" target="_blank" rel="noopener">Preview product</a>
    <a href="{{ route('admin.products.labels', $product) }}" class="btn btn-outline-secondary">Print barcode labels</a>
    <a href="{{ route('admin.catalogue.index') }}" class="btn btn-outline-secondary">Back to catalogue</a>
    @can('delete', $product)
        <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Delete this Draft product? Products with stock on hand or reserved cannot be deleted. Stock history will be retained.');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-outline-danger">Delete Draft product</button>
        </form>
    @endcan
@endsection

@section('content')
    <div class="product-edit-banner mb-4">
        @php($primaryImage = $product->images->first())
        @if ($primaryImage)
            <img src="{{ Storage::disk('public')->url($primaryImage->path) }}" alt="{{ $primaryImage->alt_text ?: $product->name }}" class="catalogue-product-image" decoding="async">
        @else
            <div class="product-edit-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}</div>
        @endif
        <div class="product-edit-summary">
            <span class="dashboard-section-kicker">Editing product</span>
            <strong>{{ $product->name }}</strong>
            <span>{{ $product->slug }} <i></i> {{ $product->variants->count() }} {{ str('variant')->plural($product->variants->count()) }}</span>
        </div>
        <span @class(['catalogue-status', 'is-published' => $product->status === App\Enums\ProductStatus::Published, 'is-draft' => $product->status === App\Enums\ProductStatus::Draft])>
            <i></i>{{ $product->status->label() }}
        </span>
        <a href="{{ route('admin.products.preview', $product) }}" class="btn btn-sm btn-admin-primary product-edit-preview-link" target="_blank" rel="noopener">Customer preview</a>
    </div>

    <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data" class="product-editor-form">
        @csrf
        @method('PUT')
        @include('admin.catalogue.products.partials.form', ['submitLabel' => 'Save product'])
    </form>
@endsection
