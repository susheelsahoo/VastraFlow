<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Staff Login | {{ config('app.name') }}</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="admin-login-page">
    <main class="container d-flex min-vh-100 align-items-center justify-content-center py-5">
        <section class="admin-login-card card w-100">
            <div class="card-body p-4 p-sm-5">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <span class="admin-brand-mark" aria-hidden="true">VF</span>
                    <div>
                        <div class="fw-semibold fs-5">{{ config('app.name') }}</div>
                        <div class="small text-admin-muted">Staff administration</div>
                    </div>
                </div>

                <h1 class="h3 fw-bold mb-2">Welcome back</h1>
                <p class="text-admin-muted mb-4">Sign in with your active staff account.</p>

                <form method="POST" action="{{ route('admin.login.store') }}" class="d-grid gap-3">
                    @csrf

                    <div>
                        <label for="email" class="form-label fw-semibold">Email address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            class="form-control form-control-lg @error('email') is-invalid @enderror"
                            autocomplete="username"
                            autofocus
                            required
                        >
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="form-label fw-semibold">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control form-control-lg @error('password') is-invalid @enderror"
                            autocomplete="current-password"
                            required
                        >
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-check">
                        <input type="checkbox" id="remember" name="remember" value="1" class="form-check-input">
                        <label for="remember" class="form-check-label">Keep me signed in</label>
                    </div>

                    <div class="text-end">
                        <a href="{{ route('admin.password.request') }}" class="small link-secondary">Forgot password?</a>
                    </div>

                    <button type="submit" class="btn btn-admin-primary btn-lg mt-2">Sign in</button>
                </form>
            </div>
        </section>
    </main>
</body>
</html>
