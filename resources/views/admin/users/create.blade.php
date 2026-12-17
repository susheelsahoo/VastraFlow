@extends('layouts.admin')

@section('title', 'Add Staff User')
@section('page-title', 'Add Staff User')
@section('page-subtitle', 'Create an account with one of the four approved staff roles.')

@section('page-actions')
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Back to staff</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.users.store') }}">
        @csrf
        @include('admin.users.partials.form', ['submitLabel' => 'Create staff account'])
    </form>
@endsection
