@extends('layouts.admin')

@section('title', 'Add Collection')
@section('page-title', 'Add Collection')
@section('page-subtitle', 'Create a curated product group for storefront merchandising.')

@section('content')
    <nav class="catalogue-section-nav mb-4" aria-label="Catalogue sections">
        <a href="{{ route('admin.products.index') }}">
            <span>PR</span><span><strong>Products</strong><small>Stock and pricing</small></span>
        </a>
        <a href="{{ route('admin.categories.index') }}">
            <span>CA</span><span><strong>Categories</strong><small>Shop navigation</small></span>
        </a>
        <a href="{{ route('admin.collections.index') }}" class="active" aria-current="page">
            <span>CO</span><span><strong>Collections</strong><small>Curated product groups</small></span>
        </a>
    </nav>

    <form method="POST" action="{{ route('admin.collections.store') }}">
        @csrf
        @include('admin.catalogue.collections.partials.form', ['submitLabel' => 'Create collection'])
    </form>
@endsection
