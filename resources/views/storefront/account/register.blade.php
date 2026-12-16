@extends('layouts.storefront')

@section('title', 'Create Account — Gurniwaz Boutique')
@section('main-class', 'container')

@section('content')
    <div class="auth-shell">
        <section class="checkout-panel auth-card">
            <span class="eyebrow">Join Gurniwaz</span>
            <h1 class="auth-heading">Create your account</h1>
            <p class="auth-subtitle">Save delivery addresses for faster checkout and follow your boutique orders.</p>

            <form method="POST" action="{{ route('customer.register.store') }}">
                @csrf
                <div class="form-grid">
                    <div class="form-field">
                        <label for="first_name">First Name</label>
                        <input type="text" id="first_name" name="first_name" value="{{ old('first_name') }}" required autocomplete="given-name" maxlength="100">
                        @error('first_name')<small class="text-danger">{{ $message }}</small>@enderror
                    </div>
                    <div class="form-field">
                        <label for="last_name">Last Name</label>
                        <input type="text" id="last_name" name="last_name" value="{{ old('last_name') }}" required autocomplete="family-name" maxlength="100">
                        @error('last_name')<small class="text-danger">{{ $message }}</small>@enderror
                    </div>
                    <div class="form-field full">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email" maxlength="255">
                        @error('email')<small class="text-danger">{{ $message }}</small>@enderror
                    </div>
                    <div class="form-field full">
                        <label for="phone">Phone / WhatsApp Number (optional)</label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone') }}" autocomplete="tel" maxlength="30">
                        @error('phone')<small class="text-danger">{{ $message }}</small>@enderror
                    </div>
                    <div class="form-field full">
                        <label for="password">Password (minimum 12 characters)</label>
                        <input type="password" id="password" name="password" required autocomplete="new-password" minlength="12">
                        @error('password')<small class="text-danger">{{ $message }}</small>@enderror
                    </div>
                    <div class="form-field full">
                        <label for="password_confirmation">Confirm Password</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" minlength="12">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block" style="margin-top: 20px;">
                    Create Account
                </button>
            </form>

            <p class="auth-footer-note">
                Already have an account?
                <a href="{{ route('customer.login') }}" class="account-link">Sign in</a>
            </p>
        </section>
    </div>
@endsection
