<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Choose Staff Password | {{ config('app.name') }}</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="admin-login-page">
    <main class="container d-flex min-vh-100 align-items-center justify-content-center py-5">
        <section class="admin-login-card card w-100">
            <div class="card-body p-4 p-sm-5">
                <h1 class="h3 fw-bold mb-2">Choose a new password</h1>
                <p class="text-admin-muted mb-4">Use at least 12 characters for your staff account.</p>

                <form method="POST" action="{{ route('admin.password.update') }}" class="d-grid gap-3">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <div>
                        <label for="email" class="form-label fw-semibold">Email address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email', $email) }}"
                            class="form-control @error('email') is-invalid @enderror"
                            autocomplete="username"
                            required
                        >
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div>
                        <label for="password" class="form-label fw-semibold">New password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control @error('password') is-invalid @enderror"
                            autocomplete="new-password"
                            required
                        >
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="form-label fw-semibold">Confirm new password</label>
                        <input
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            class="form-control"
                            autocomplete="new-password"
                            required
                        >
                    </div>

                    <button type="submit" class="btn btn-admin-primary btn-lg">Reset password</button>
                </form>
            </div>
        </section>
    </main>
</body>
</html>
