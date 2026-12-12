@extends('layouts.admin')

@section('title', 'Edit Category')
@section('page-title', 'Edit Category')
@section('page-subtitle', 'Update the category details, home page image, and storefront visibility.')

@section('content')
    <form method="POST" action="{{ route('admin.categories.update', $category) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.catalogue.categories.partials.form', ['submitLabel' => 'Save category'])
    </form>
@endsection
