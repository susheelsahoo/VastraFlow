@extends('layouts.admin')

@section('title', 'Add Product')
@section('page-title', 'Add Product')
@section('page-subtitle', 'Create product content, pricing, merchandising, and images.')

@section('content')
    <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data">
        @csrf
        @include('admin.catalogue.products.partials.form', ['submitLabel' => 'Create product'])
    </form>
@endsection
