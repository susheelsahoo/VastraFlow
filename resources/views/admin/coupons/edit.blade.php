@extends('layouts.admin')

@section('title', 'Edit Coupon')
@section('page-title', 'Edit Coupon')
@section('page-subtitle', 'Update the discount code and its redemption limits.')

@section('content')
    <form method="POST" action="{{ route('admin.coupons.update', $coupon) }}">
        @csrf
        @method('PUT')
        @include('admin.coupons.partials.form', ['submitLabel' => 'Save coupon'])
    </form>
@endsection
