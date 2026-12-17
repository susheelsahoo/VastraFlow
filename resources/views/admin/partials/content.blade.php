<main class="admin-main" id="adminContent" aria-label="Main content">
    <div class="container-fluid px-3 px-lg-4 py-4">
        @hasSection('page-title')
            <div class="admin-page-header d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
                <div>
                    <p class="text-uppercase small fw-semibold text-admin-muted mb-1">@yield('page-eyebrow', 'Administration')</p>
                    <h1 class="h2 fw-bold mb-1">@yield('page-title')</h1>
                    @hasSection('page-subtitle')
                        <p class="text-admin-muted mb-0">@yield('page-subtitle')</p>
                    @endif
                </div>

                @hasSection('page-actions')
                    <div class="d-flex align-items-center gap-2">
                        @yield('page-actions')
                    </div>
                @endif
            </div>
        @endif

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @yield('content')
    </div>
</main>
