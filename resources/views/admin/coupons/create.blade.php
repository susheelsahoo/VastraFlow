@extends('layouts.admin')

@section('title', 'Add Coupon')
@section('page-title', 'Add Coupon')
@section('page-subtitle', 'Create a discount code for promotional use.')

@section('content')
    <form method="POST" action="{{ route('admin.coupons.store') }}">
        @csrf
        @include('admin.coupons.partials.form', ['submitLabel' => 'Create coupon'])
    </form>
@endsection
