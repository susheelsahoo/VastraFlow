@extends('layouts.admin')

@section('title', 'Edit Collection')
@section('page-title', 'Edit Collection')
@section('page-subtitle', 'Update collection merchandising and availability.')

@section('content')
    <form method="POST" action="{{ route('admin.collections.update', $collection) }}">
        @csrf
        @method('PUT')
        @include('admin.catalogue.collections.partials.form', ['submitLabel' => 'Save collection'])
    </form>
@endsection
