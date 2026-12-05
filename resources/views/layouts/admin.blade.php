<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Administration') | {{ config('app.name') }}</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body>
    <header class="admin-topbar navbar fixed-top px-3 px-lg-4">
        <div class="d-flex align-items-center gap-3">
            <button
                type="button"
                class="navbar-toggler d-lg-none"
                data-bs-toggle="offcanvas"
                data-bs-target="#adminSidebar"
                aria-controls="adminSidebar"
                aria-label="Open navigation"
            >
                <span class="navbar-toggler-icon"></span>
            </button>
            <a href="{{ route('admin.dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none text-dark">
                <span class="admin-brand-mark" aria-hidden="true">VF</span>
                <span class="fw-bold">{{ config('app.name') }}</span>
            </a>
        </div>

        <div class="dropdown">
            <button class="btn btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                {{ auth()->user()->name }}
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><span class="dropdown-item-text small text-admin-muted">{{ auth()->user()->email }}</span></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item">Sign out</button>
                    </form>
                </li>
            </ul>
        </div>
    </header>

    <aside class="admin-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="adminSidebar" aria-labelledby="adminSidebarLabel">
        <div class="offcanvas-header border-bottom border-secondary d-lg-none">
            <h2 class="offcanvas-title h5" id="adminSidebarLabel">Administration</h2>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-3">
            <nav class="nav nav-pills flex-column gap-1" aria-label="Admin navigation">
                <a href="{{ route('admin.dashboard') }}" class="nav-link active" aria-current="page">Dashboard</a>
                <span class="nav-link opacity-50" aria-disabled="true">CRM Customers</span>
                <span class="nav-link opacity-50" aria-disabled="true">Catalogue</span>
                <span class="nav-link opacity-50" aria-disabled="true">Inventory</span>
                <span class="nav-link opacity-50" aria-disabled="true">Point of Sale</span>
                <span class="nav-link opacity-50" aria-disabled="true">Online Orders</span>
                <span class="nav-link opacity-50" aria-disabled="true">Reports</span>
            </nav>
            <div class="mt-auto pt-4 small text-white-50">Admin foundation ready</div>
        </div>
    </aside>

    <main class="admin-main">
        <div class="container-fluid px-3 px-lg-4 py-4">
            @yield('content')
        </div>
    </main>
</body>
</html>
