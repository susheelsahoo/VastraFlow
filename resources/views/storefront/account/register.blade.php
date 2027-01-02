@extends('layouts.storefront')

@section('title', 'Create Account — Gurniwaz Boutique')
@section('main-class', 'container')

@section('content')
    <div class="auth-shell">
        <div class="auth-split">
            @include('storefront.account.partials.auth-showcase', [
                'showcaseEyebrow' => 'Gurniwaz Boutique',
                'showcaseTitle' => 'Create your boutique account',
                'showcaseCopy' => 'Save your address once for quicker ordering and keep track of every purchase.',
            ])

            <section class="auth-form-panel">
                <span class="eyebrow">New Customer</span>
                <h1 class="auth-heading">Create your account</h1>
                <p class="auth-subtitle">Complete your details below to register in seconds.</p>

                <form method="POST" action="{{ route('customer.register.store') }}">
                    @csrf
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="first_name">First Name</label>
                            <input type="text" id="first_name" name="first_name" value="{{ old('first_name') }}" required autocomplete="given-name" maxlength="100" placeholder="Enter first name" class="@error('first_name') is-invalid @enderror">
                            @error('first_name')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="form-field">
                            <label for="last_name">Last Name</label>
                            <input type="text" id="last_name" name="last_name" value="{{ old('last_name') }}" required autocomplete="family-name" maxlength="100" placeholder="Enter last name" class="@error('last_name') is-invalid @enderror">
                            @error('last_name')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="form-field">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email" maxlength="255" placeholder="Enter your email address" class="@error('email') is-invalid @enderror">
                            @error('email')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="form-field">
                            <label for="phone">Phone / WhatsApp (optional)</label>
                            <input type="text" id="phone" name="phone" value="{{ old('phone') }}" autocomplete="tel" maxlength="30" placeholder="+91 98765 43210" class="@error('phone') is-invalid @enderror">
                            @error('phone')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="form-field">
                            <label for="password">Password (min 12 chars)</label>
                            <input type="password" id="password" name="password" required autocomplete="new-password" minlength="12" class="@error('password') is-invalid @enderror">
                            @error('password')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="form-field">
                            <label for="password_confirmation">Confirm Password</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" minlength="12" class="@error('password') is-invalid @enderror">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block auth-submit-btn">
                        Create Account
                    </button>
                </form>

                <p class="auth-footer-note">
                    Already have an account?
                    <a href="{{ route('customer.login') }}" class="account-link">Sign in</a>
                </p>
            </section>
        </div>
    </div>
@endsection
