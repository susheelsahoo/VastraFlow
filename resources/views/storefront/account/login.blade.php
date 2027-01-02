@extends('layouts.storefront')

@section('title', 'Sign In — Gurniwaz Boutique')
@section('main-class', 'container')

@section('content')
    <div class="auth-shell">
        <div class="auth-split">
            @include('storefront.account.partials.auth-showcase', [
                'showcaseEyebrow' => 'Gurniwaz Boutique',
                'showcaseTitle' => 'Welcome back',
                'showcaseCopy' => 'Sign in to check your recent orders, saved addresses, and account details.',
            ])

            <section class="auth-form-panel">
                <span class="eyebrow">Customer Account</span>
                <h1 class="auth-heading">Sign in</h1>
                <p class="auth-subtitle">Enter your email and password to continue.</p>

                @if (session('status'))
                    <div class="account-status" role="status">{{ session('status') }}</div>
                @endif

                <form method="POST" action="{{ route('customer.login.store') }}">
                    @csrf
                    <div class="form-grid">
                        <div class="form-field full">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email" maxlength="255" placeholder="Enter your email address" class="@error('email') is-invalid @enderror">
                            @error('email')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="form-field full">
                            <label for="password">Password</label>
                            <input type="password" id="password" name="password" required autocomplete="current-password" class="@error('password') is-invalid @enderror">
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

                    <button type="submit" class="btn btn-primary btn-block auth-submit-btn">
                        Sign In
                    </button>
                </form>

                <p class="auth-footer-note">
                    New to Gurniwaz Boutique?
                    <a href="{{ route('customer.register') }}" class="account-link">Create an account</a>
                </p>
            </section>
        </div>
    </div>
@endsection
