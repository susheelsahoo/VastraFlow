@extends('layouts.storefront')

@section('title', 'Sign In — Gurniwaz Boutique')
@section('main-class', 'container')

@section('content')
    <div class="auth-shell">
        <section class="checkout-panel auth-card">
            <span class="eyebrow">Customer Account</span>
            <h1 class="auth-heading">Sign in</h1>
            <p class="auth-subtitle">Access your saved addresses, profile preferences, and boutique order history.</p>

            @if (session('status'))
                <div class="account-status" role="status">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('customer.login.store') }}">
                @csrf
                <div class="form-grid">
                    <div class="form-field full">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email" maxlength="255" placeholder="simran.kaur@example.com">
                        @error('email')<small class="text-danger">{{ $message }}</small>@enderror
                    </div>
                    <div class="form-field full">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required autocomplete="current-password">
                        @error('password')<small class="text-danger">{{ $message }}</small>@enderror
                    </div>
                    <div class="form-field full account-row-between">
                        <label class="account-checkbox">
                            <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                            <span>Keep me signed in</span>
                        </label>
                        <a href="{{ route('customer.password.request') }}" class="account-link">Forgot password?</a>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block" style="margin-top: 20px;">
                    Sign In
                </button>
            </form>

            <p class="auth-footer-note">
                New to Gurniwaz Boutique?
                <a href="{{ route('customer.register') }}" class="account-link">Create an account</a>
            </p>
        </section>
    </div>
@endsection
