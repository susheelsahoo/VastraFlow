@extends('layouts.storefront')

@section('title', 'Forgot Password — Gurniwaz Boutique')
@section('main-class', 'container')

@section('content')
    <div class="auth-shell">
        <div class="auth-split">
            @include('storefront.account.partials.auth-showcase', [
                'showcaseEyebrow' => 'Gurniwaz Boutique',
                'showcaseTitle' => 'Forgot your password?',
                'showcaseCopy' => 'Enter the email address you registered with and we will send you a reset link.',
            ])

            <section class="auth-form-panel">
                <span class="eyebrow">Account Recovery</span>
                <h1 class="auth-heading">Reset your password</h1>
                <p class="auth-subtitle">Enter your registered email address below.</p>

                @if (session('status'))
                    <div class="account-status" role="status">{{ session('status') }}</div>
                @endif
                @if (session('mail_error'))
                    <div class="account-error" role="alert">{{ session('mail_error') }}</div>
                @endif

                <form method="POST" action="{{ route('customer.password.email') }}">
                    @csrf
                    <div class="form-grid">
                        <div class="form-field full">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email" maxlength="255" placeholder="Enter your email address" class="@error('email') is-invalid @enderror">
                            @error('email')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block auth-submit-btn">
                        Send Reset Link
                    </button>
                </form>

                <p class="auth-footer-note">
                    Remembered your password?
                    <a href="{{ route('customer.login') }}" class="account-link">Back to sign in</a>
                </p>
            </section>
        </div>
    </div>
@endsection
