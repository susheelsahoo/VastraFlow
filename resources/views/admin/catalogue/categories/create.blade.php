@extends('layouts.admin')

@section('title', 'Add Category')
@section('page-title', 'Add Category')
@section('page-subtitle', 'Create a category for organizing catalogue products.')

@section('content')
    <form method="POST" action="{{ route('admin.categories.store') }}">
        @csrf
        @include('admin.catalogue.categories.partials.form', ['submitLabel' => 'Create category'])
    </form>
@endsection
