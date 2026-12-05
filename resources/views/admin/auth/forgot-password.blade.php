<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Reset Staff Password | {{ config('app.name') }}</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="admin-login-page">
    <main class="container d-flex min-vh-100 align-items-center justify-content-center py-5">
        <section class="admin-login-card card w-100">
            <div class="card-body p-4 p-sm-5">
                <a href="{{ route('admin.login') }}" class="small link-secondary text-decoration-none">&larr; Back to sign in</a>
                <h1 class="h3 fw-bold mt-4 mb-2">Reset your password</h1>
                <p class="text-admin-muted mb-4">Enter your staff email address and we will send a secure reset link.</p>

                @if (session('status'))
                    <div class="alert alert-success" role="status">{{ session('status') }}</div>
                @endif

                <form method="POST" action="{{ route('admin.password.email') }}" class="d-grid gap-3">
                    @csrf
                    <div>
                        <label for="email" class="form-label fw-semibold">Email address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            class="form-control form-control-lg @error('email') is-invalid @enderror"
                            autocomplete="email"
                            autofocus
                            required
                        >
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-admin-primary btn-lg">Send reset link</button>
                </form>
            </div>
        </section>
    </main>
</body>
</html>
