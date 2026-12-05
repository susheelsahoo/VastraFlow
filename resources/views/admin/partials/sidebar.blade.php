<aside
    class="admin-sidebar offcanvas-lg offcanvas-start"
    tabindex="-1"
    id="adminSidebar"
    aria-labelledby="adminSidebarLabel"
>
    <div class="offcanvas-header border-bottom border-secondary d-lg-none">
        <h2 class="offcanvas-title h5" id="adminSidebarLabel">Administration</h2>
        <button
            type="button"
            class="btn-close btn-close-white"
            data-bs-dismiss="offcanvas"
            data-bs-target="#adminSidebar"
            aria-label="Close navigation"
        ></button>
    </div>

    <div class="offcanvas-body d-flex flex-column p-3">
        <nav class="nav nav-pills flex-column gap-1" aria-label="Admin navigation">
            <span class="admin-sidebar-section">Overview</span>
            <a
                href="{{ route('admin.dashboard') }}"
                @class(['nav-link', 'active' => $currentRoute === 'admin.dashboard'])
                @if ($currentRoute === 'admin.dashboard') aria-current="page" @endif
            >
                Dashboard
            </a>

            <span class="admin-sidebar-section mt-3">Management</span>
            @can('viewAny', App\Models\User::class)
                <a
                    href="{{ route('admin.users.index') }}"
                    @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.users.')])
                    @if (str_starts_with($currentRoute ?? '', 'admin.users.')) aria-current="page" @endif
                >
                    Staff Users
                </a>
            @endcan
            <span class="nav-link disabled" aria-disabled="true">CRM Customers</span>
            <span class="nav-link disabled" aria-disabled="true">Catalogue</span>
            <span class="nav-link disabled" aria-disabled="true">Inventory</span>
            <span class="nav-link disabled" aria-disabled="true">Point of Sale</span>
            <span class="nav-link disabled" aria-disabled="true">Online Orders</span>

            <span class="admin-sidebar-section mt-3">Insights</span>
            <span class="nav-link disabled" aria-disabled="true">Reports</span>
        </nav>

        <div class="admin-sidebar-footer mt-auto pt-4">
            <div class="small fw-semibold text-white">CMR Clothing</div>
            <div class="small text-white-50">Two-store commerce system</div>
        </div>
    </div>
</aside>
