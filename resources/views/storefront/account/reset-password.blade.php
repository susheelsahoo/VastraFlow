@extends('layouts.storefront')

@section('title', 'Set New Password — Gurniwaz Boutique')
@section('main-class', 'container')

@section('content')
    <div class="auth-shell">
        <div class="auth-split">
            @include('storefront.account.partials.auth-showcase', [
                'showcaseEyebrow' => 'Gurniwaz Boutique',
                'showcaseTitle' => 'Set a new password',
                'showcaseCopy' => 'Pick a new password with at least 12 characters so you can sign back in.',
            ])

            <section class="auth-form-panel">
                <span class="eyebrow">Account Recovery</span>
                <h1 class="auth-heading">Choose a new password</h1>
                <p class="auth-subtitle">Complete the fields below to update your password.</p>

                <form method="POST" action="{{ route('customer.password.update') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    @error('token')<div class="account-error" role="alert">{{ $message }}</div>@enderror

                    <div class="form-grid">
                        <div class="form-field full">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email" maxlength="255" class="@error('email') is-invalid @enderror">
                            @error('email')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="form-field">
                            <label for="password">New Password (min 12 chars)</label>
                            <input type="password" id="password" name="password" required autocomplete="new-password" minlength="12" class="@error('password') is-invalid @enderror">
                            @error('password')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="form-field">
                            <label for="password_confirmation">Confirm Password</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" minlength="12" class="@error('password') is-invalid @enderror">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block auth-submit-btn">
                        Update Password
                    </button>
                </form>
            </section>
        </div>
    </div>
@endsection
