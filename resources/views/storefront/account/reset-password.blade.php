@extends('layouts.storefront')

@section('title', 'Set New Password — Gurniwaz Boutique')
@section('main-class', 'container')

@section('content')
    <div class="auth-shell">
        <section class="checkout-panel auth-card">
            <span class="eyebrow">Account Recovery</span>
            <h1 class="auth-heading">Choose a new password</h1>
            <p class="auth-subtitle">Set a new password of at least 12 characters for your customer account.</p>

            <form method="POST" action="{{ route('customer.password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="form-grid">
                    <div class="form-field full">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email" maxlength="255">
                        @error('email')<small class="text-danger">{{ $message }}</small>@enderror
                    </div>
                    <div class="form-field full">
                        <label for="password">New Password (minimum 12 characters)</label>
                        <input type="password" id="password" name="password" required autocomplete="new-password" minlength="12">
                        @error('password')<small class="text-danger">{{ $message }}</small>@enderror
                    </div>
                    <div class="form-field full">
                        <label for="password_confirmation">Confirm New Password</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" minlength="12">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block" style="margin-top: 20px;">
                    Update Password
                </button>
            </form>
        </section>
    </div>
@endsection
