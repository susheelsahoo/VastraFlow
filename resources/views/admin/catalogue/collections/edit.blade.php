@extends('layouts.admin')

@section('title', 'Edit Collection')
@section('page-title', 'Edit Collection')
@section('page-subtitle', 'Update collection merchandising and availability.')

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

    <form method="POST" action="{{ route('admin.collections.update', $collection) }}">
        @csrf
        @method('PUT')
        @include('admin.catalogue.collections.partials.form', ['submitLabel' => 'Save collection'])
    </form>
@endsection
