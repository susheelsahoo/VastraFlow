@extends('layouts.admin')

@section('title', 'Edit Staff User')
@section('page-title', 'Edit Staff User')
@section('page-subtitle', 'Update access carefully; permission changes take effect immediately.')

@section('page-actions')
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Back to staff</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.users.update', $staffUser) }}">
        @csrf
        @method('PUT')
        @include('admin.users.partials.form', ['submitLabel' => 'Save changes'])
    </form>
@endsection
