@extends('layouts.admin')

@section('title', 'Edit Customer')
@section('page-title', 'Edit Customer')
@section('page-subtitle', 'Update customer details while retaining auditable profile history.')

@section('page-actions')
    <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-outline-secondary">Back to customer</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.customers.update', $customer) }}">
        @csrf
        @method('PUT')
        @include('admin.customers.partials.form', ['submitLabel' => 'Save changes'])
    </form>
@endsection
