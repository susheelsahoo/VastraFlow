@extends('layouts.admin')

@section('title', 'Add Customer')
@section('page-title', 'Add Customer')
@section('page-subtitle', 'Create a customer profile with validated contact and address information.')

@section('page-actions')
    <a href="{{ route('admin.customers.index') }}" class="btn btn-outline-secondary">Back to customers</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.customers.store') }}">
        @csrf
        @include('admin.customers.partials.form', ['submitLabel' => 'Create customer'])
    </form>
@endsection
