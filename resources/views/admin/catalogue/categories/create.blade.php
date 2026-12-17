@extends('layouts.admin')

@section('title', 'Add Category')
@section('page-title', 'Add category')
@section('page-subtitle', 'Set up a new storefront category and give it a home page image.')

@section('content')
    <form method="POST" action="{{ route('admin.categories.store') }}" enctype="multipart/form-data">
        @csrf
        @include('admin.catalogue.categories.partials.form', ['submitLabel' => 'Create category'])
    </form>
@endsection
