@extends('layouts.storefront')

@section('title', 'Forgot Password — Gurniwaz Boutique')
@section('main-class', 'container')

@section('content')
    <div class="auth-shell">
        <section class="checkout-panel auth-card">
            <span class="eyebrow">Account Recovery</span>
            <h1 class="auth-heading">Reset your password</h1>
            <p class="auth-subtitle">Enter your account email and we will send a password reset link.</p>

            @if (session('status'))
                <div class="account-status" role="status">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('customer.password.email') }}">
                @csrf
                <div class="form-grid">
                    <div class="form-field full">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email" maxlength="255">
                        @error('email')<small class="text-danger">{{ $message }}</small>@enderror
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block" style="margin-top: 20px;">
                    Send Reset Link
                </button>
            </form>

            <p class="auth-footer-note">
                Remembered your password?
                <a href="{{ route('customer.login') }}" class="account-link">Back to sign in</a>
            </p>
        </section>
    </div>
@endsection
