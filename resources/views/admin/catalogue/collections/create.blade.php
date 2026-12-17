@extends('layouts.admin')

@section('title', 'Add Collection')
@section('page-title', 'Add Collection')
@section('page-subtitle', 'Create a curated product group for storefront merchandising.')

@section('content')
    <form method="POST" action="{{ route('admin.collections.store') }}">
        @csrf
        @include('admin.catalogue.collections.partials.form', ['submitLabel' => 'Create collection'])
    </form>
@endsection
