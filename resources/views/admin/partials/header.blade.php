<header class="admin-topbar navbar fixed-top px-3 px-lg-4" aria-label="Primary header">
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
        <button
            type="button"
            class="navbar-toggler admin-sidebar-desktop-toggle d-none d-lg-inline-flex"
            data-admin-sidebar-desktop-toggle
            aria-controls="adminSidebar"
            aria-expanded="true"
            aria-label="Close navigation"
            title="Close navigation"
        >
            <span class="navbar-toggler-icon"></span>
        </button>

        <a href="{{ route('admin.dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none text-dark">
            @if ($websiteBrandLogoUrl)
                <img src="{{ $websiteBrandLogoUrl }}" alt="{{ $websiteBrandName }} logo" class="admin-brand-logo">
            @else
                <span class="admin-brand-mark" aria-hidden="true">GB</span>
            @endif
            <span>
                <span class="d-block fw-bold lh-sm">{{ $websiteBrandName }}</span>
                <span class="d-none d-sm-block small text-admin-muted lh-sm">Administration Panel</span>
            </span>
        </a>
    </div>

    <div class="d-flex align-items-center gap-2 gap-lg-3">
        <a
            href="{{ route('admin.settings.edit') }}"
            @class([
                'admin-whatsapp-status',
                'is-connected' => $whatsAppHeaderStatus['connected'],
                'is-unavailable' => $whatsAppHeaderStatus['configured'] && ! $whatsAppHeaderStatus['available'],
                'is-disconnected' => ! $whatsAppHeaderStatus['connected'] && ($whatsAppHeaderStatus['available'] ?? false),
                'is-not-configured' => ! $whatsAppHeaderStatus['configured'],
            ])
            aria-label="WhatsApp status: {{ $whatsAppHeaderStatus['status_label'] }}. Open WhatsApp settings."
            title="WhatsApp: {{ $whatsAppHeaderStatus['status_label'] }}"
        >
            <span class="admin-whatsapp-status-dot" aria-hidden="true"></span>
            <span class="d-none d-sm-inline">WhatsApp</span>
            <span class="admin-whatsapp-status-label">{{ $whatsAppHeaderStatus['status_label'] }}</span>
        </a>

        <div class="dropdown">
            <button
                class="admin-user-menu btn btn-light d-flex align-items-center gap-2 dropdown-toggle"
                type="button"
                data-bs-toggle="dropdown"
                aria-expanded="false"
            >
                <span class="admin-user-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <span class="d-none d-sm-block text-start">
                    <span class="d-block fw-semibold lh-sm">{{ $user->name }}</span>
                    <span class="d-block small text-admin-muted lh-sm">{{ $user->role->label() }}</span>
                </span>
            </button>

            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li>
                    <span class="dropdown-item-text">
                        <span class="d-block fw-semibold">{{ $user->name }}</span>
                        <span class="d-block small text-admin-muted">{{ $user->email }}</span>
                    </span>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item">Sign out</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
