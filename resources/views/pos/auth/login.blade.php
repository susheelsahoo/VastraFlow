@extends('layouts.pos-auth')

@section('title', 'POS Login')

@section('content')
    <main class="pos-login-shell">
        <section class="pos-login-visual" aria-labelledby="posLoginWelcome">
            <div class="pos-login-visual-content">
                <a href="{{ route('storefront.home') }}" class="pos-login-brand">
                    <span class="pos-brand-mark" aria-hidden="true">GB</span>
                    <span>
                        <strong>Gurniwaz Boutique</strong>
                        <small>Retail operations</small>
                    </span>
                </a>

                <div>
                    <span class="pos-login-kicker">Store counter access</span>
                    <h1 id="posLoginWelcome">A faster checkout experience for every customer.</h1>
                    <p>Scan products, manage the current basket, select payment methods, and prepare receipts from one focused counter screen.</p>
                </div>

                <div class="pos-login-features">
                    <div><strong>Fast</strong><span>Barcode-ready workflow</span></div>
                    <div><strong>Scoped</strong><span>Assigned-store access</span></div>
                    <div><strong>Audited</strong><span>Protected staff sessions</span></div>
                </div>
            </div>
        </section>

        <section class="pos-login-form-panel">
            <div class="pos-login-form-wrap">
                <div class="pos-login-mobile-brand">
                    <span class="pos-brand-mark" aria-hidden="true">GB</span>
                    <strong>Gurniwaz Boutique POS</strong>
                </div>

                <span class="pos-eyebrow">Secure staff access</span>
                <h2>Open your store counter</h2>
                <p class="pos-login-intro">Sign in with an active administrator or assigned cashier account.</p>

                @if (session('error'))
                    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
                @endif

                <form method="POST" action="{{ route('pos.login.store') }}" class="pos-login-form">
                    @csrf

                    <div>
                        <label for="email" class="form-label">Staff email address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            class="form-control form-control-lg @error('email') is-invalid @enderror"
                            autocomplete="username"
                            placeholder="cashier@gurniwaz.test"
                            autofocus
                            required
                        >
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div>
                        <div class="d-flex align-items-center justify-content-between gap-3">
                            <label for="password" class="form-label">Password</label>
                            <a href="{{ route('admin.password.request') }}" class="pos-login-link">Forgot password?</a>
                        </div>
                        <div class="pos-password-field">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control form-control-lg @error('password') is-invalid @enderror"
                                autocomplete="current-password"
                                required
                            >
                            <button type="button" data-toggle-password aria-label="Show password">Show</button>
                        </div>
                        @error('password')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-check">
                        <input type="checkbox" id="remember" name="remember" value="1" class="form-check-input">
                        <label for="remember" class="form-check-label">Keep this counter signed in</label>
                    </div>

                    <button type="submit" class="btn pos-login-button btn-lg">Sign in to POS</button>
                </form>

                <div class="pos-login-security-note">
                    <strong>Protected checkout</strong>
                    <span>Sales, payments, and stock movements are recorded together. Card details are never stored.</span>
                </div>

                <a href="{{ route('admin.login') }}" class="pos-admin-login-link">Go to administration login</a>
            </div>
        </section>
    </main>

@endsection
