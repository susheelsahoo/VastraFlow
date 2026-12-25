@php
    $catalogueIsActive = str_starts_with($currentRoute ?? '', 'admin.catalogue.')
        || str_starts_with($currentRoute ?? '', 'admin.products.')
        || str_starts_with($currentRoute ?? '', 'admin.categories.')
        || str_starts_with($currentRoute ?? '', 'admin.collections.');
    $productUploadIsActive = ($currentRoute ?? '') === 'admin.products.import-form';
    $inventoryIsActive = str_starts_with($currentRoute ?? '', 'admin.inventory.')
        || str_starts_with($currentRoute ?? '', 'admin.stock-movements.');
@endphp

<aside
    class="admin-sidebar offcanvas-lg offcanvas-start"
    tabindex="-1"
    id="adminSidebar"
    aria-labelledby="adminSidebarLabel"
>
    <svg class="admin-sidebar-icon-library" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
        <symbol id="sidebar-dashboard" viewBox="0 0 24 24"><rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/></symbol>
        <symbol id="sidebar-orders" viewBox="0 0 24 24"><path d="M4 5h16v15H4zM8 5V3h8v2M8 10h8M8 14h5"/></symbol>
        <symbol id="sidebar-catalogue" viewBox="0 0 24 24"><path d="m12 3 9 5-9 5-9-5 9-5ZM3 12l9 5 9-5M3 16l9 5 9-5"/></symbol>
        <symbol id="sidebar-products" viewBox="0 0 24 24"><path d="M4 7h16v14H4zM3 7l2-4h14l2 4M8 11h8"/></symbol>
        <symbol id="sidebar-upload" viewBox="0 0 24 24"><path d="M12 16V4m-4 4 4-4 4 4M4 15v5h16v-5"/></symbol>
        <symbol id="sidebar-categories" viewBox="0 0 24 24"><path d="M4 4h7v7H4zM14 4h6v7h-6zM4 14h7v6H4zM14 14h6v6h-6z"/></symbol>
        <symbol id="sidebar-collections" viewBox="0 0 24 24"><path d="M4 5h16v15H4zM8 3h8v4H8zM8 11h8M8 15h5"/></symbol>
        <symbol id="sidebar-inventory" viewBox="0 0 24 24"><path d="m12 3 9 4.5v9L12 21l-9-4.5v-9L12 3ZM3 7.5 12 12l9-4.5M12 12v9M7.5 5.25l9 4.5"/></symbol>
        <symbol id="sidebar-movements" viewBox="0 0 24 24"><path d="M4 7h14m-4-4 4 4-4 4M20 17H6m4 4-4-4 4-4"/></symbol>
        <symbol id="sidebar-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"/><path d="M2 21v-2a7 7 0 0 1 14 0v2M17 4a4 4 0 0 1 0 8m1 3a6 6 0 0 1 4 6"/></symbol>
        <symbol id="sidebar-customers" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></symbol>
        <symbol id="sidebar-coupons" viewBox="0 0 24 24"><path d="M3 8a2 2 0 0 0 0 4v4h18v-4a2 2 0 0 1 0-4V4H3v4ZM12 4v2m0 3v2m0 3v2"/></symbol>
        <symbol id="sidebar-reviews" viewBox="0 0 24 24"><path d="m12 3 2.8 5.7L21 9.6l-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z"/></symbol>
        <symbol id="sidebar-pos" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="13" rx="2"/><path d="M7 21h10m-5-4v4M7 8h10M7 12h5"/></symbol>
        <symbol id="sidebar-settings" viewBox="0 0 24 24"><path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.6a8 8 0 0 1-1.5.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.5-.9l-1.7.6-1.4-2.4 1.4-1.1a8 8 0 0 1 0-1.8l-1.4-1.1 1.4-2.4 1.7.6a8 8 0 0 1 1.5-.9l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.5.9l1.7-.6 1.4 2.4-1.4 1.1a8 8 0 0 1 0 1.7Z"/></symbol>
        <symbol id="sidebar-reports" viewBox="0 0 24 24"><path d="M4 20V4m0 16h17M8 16v-4m5 4V7m5 9v-7"/></symbol>
    </svg>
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
                <svg class="admin-sidebar-icon"><use href="#sidebar-dashboard"/></svg><span class="admin-sidebar-label">Dashboard</span>
            </a>

            @can('viewAny', App\Models\Order::class)
                <a
                    href="{{ route('admin.orders.index') }}"
                    @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.orders.')])
                    @if (str_starts_with($currentRoute ?? '', 'admin.orders.')) aria-current="page" @endif
                >
                    <svg class="admin-sidebar-icon"><use href="#sidebar-orders"/></svg><span class="admin-sidebar-label">Online Orders</span>
                </a>
            @endcan
            @can('viewAny', App\Models\Product::class)
                <button
                    type="button"
                    @class(['nav-link', 'admin-sidebar-toggle', 'active' => $catalogueIsActive, 'collapsed' => ! $catalogueIsActive])
                    data-bs-toggle="collapse"
                    data-bs-target="#catalogueSidebarMenu"
                    aria-expanded="{{ $catalogueIsActive ? 'true' : 'false' }}"
                    aria-controls="catalogueSidebarMenu"
                >
                    <svg class="admin-sidebar-icon"><use href="#sidebar-catalogue"/></svg><span class="admin-sidebar-label">Catalogue</span>
                    <span class="admin-sidebar-chevron" aria-hidden="true"></span>
                </button>
                <div id="catalogueSidebarMenu" @class(['collapse', 'show' => $catalogueIsActive])>
                    <nav class="admin-sidebar-submenu" aria-label="Catalogue navigation">
                        <a
                            href="{{ route('admin.catalogue.index') }}"
                            @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.catalogue.') || (str_starts_with($currentRoute ?? '', 'admin.products.') && ! $productUploadIsActive)])
                            @if (str_starts_with($currentRoute ?? '', 'admin.catalogue.') || (str_starts_with($currentRoute ?? '', 'admin.products.') && ! $productUploadIsActive)) aria-current="page" @endif
                        >
                            <svg class="admin-sidebar-icon"><use href="#sidebar-products"/></svg><span class="admin-sidebar-label">Products</span>
                        </a>
                        @can('create', App\Models\Product::class)
                            <a
                                href="{{ route('admin.products.import-form') }}"
                                @class(['nav-link', 'active' => $productUploadIsActive])
                                @if ($productUploadIsActive) aria-current="page" @endif
                            >
                                <svg class="admin-sidebar-icon"><use href="#sidebar-upload"/></svg><span class="admin-sidebar-label">Upload Products</span>
                            </a>
                        @endcan
                        <a
                            href="{{ route('admin.categories.index') }}"
                            @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.categories.')])
                            @if (str_starts_with($currentRoute ?? '', 'admin.categories.')) aria-current="page" @endif
                        >
                            <svg class="admin-sidebar-icon"><use href="#sidebar-categories"/></svg><span class="admin-sidebar-label">Categories</span>
                        </a>
                        <a
                            href="{{ route('admin.collections.index') }}"
                            @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.collections.')])
                            @if (str_starts_with($currentRoute ?? '', 'admin.collections.')) aria-current="page" @endif
                        >
                            <svg class="admin-sidebar-icon"><use href="#sidebar-collections"/></svg><span class="admin-sidebar-label">Collections</span>
                        </a>
                    </nav>
                </div>
            @endcan
            @can('viewAny', App\Models\Inventory::class)
                <button
                    type="button"
                    @class(['nav-link', 'admin-sidebar-toggle', 'active' => $inventoryIsActive, 'collapsed' => ! $inventoryIsActive])
                    data-bs-toggle="collapse"
                    data-bs-target="#inventorySidebarMenu"
                    aria-expanded="{{ $inventoryIsActive ? 'true' : 'false' }}"
                    aria-controls="inventorySidebarMenu"
                >
                    <svg class="admin-sidebar-icon"><use href="#sidebar-inventory"/></svg><span class="admin-sidebar-label">Inventory</span>
                    <span class="admin-sidebar-chevron" aria-hidden="true"></span>
                </button>
                <div id="inventorySidebarMenu" @class(['collapse', 'show' => $inventoryIsActive])>
                    <nav class="admin-sidebar-submenu" aria-label="Inventory navigation">
                        <a
                            href="{{ route('admin.inventory.index') }}"
                            @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.inventory.')])
                            @if (str_starts_with($currentRoute ?? '', 'admin.inventory.')) aria-current="page" @endif
                        >
                            <svg class="admin-sidebar-icon"><use href="#sidebar-inventory"/></svg><span class="admin-sidebar-label">Current Stock</span>
                        </a>
                        <a
                            href="{{ route('admin.stock-movements.index') }}"
                            @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.stock-movements.')])
                            @if (str_starts_with($currentRoute ?? '', 'admin.stock-movements.')) aria-current="page" @endif
                        >
                            <svg class="admin-sidebar-icon"><use href="#sidebar-movements"/></svg><span class="admin-sidebar-label">Movement History</span>
                        </a>
                    </nav>
                </div>
            @endcan
            <span class="admin-sidebar-section mt-3">Management</span>
            @can('viewAny', App\Models\User::class)
                <a
                    href="{{ route('admin.users.index') }}"
                    @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.users.')])
                    @if (str_starts_with($currentRoute ?? '', 'admin.users.')) aria-current="page" @endif
                >
                    <svg class="admin-sidebar-icon"><use href="#sidebar-users"/></svg><span class="admin-sidebar-label">Staff Users</span>
                </a>
            @endcan
            @can('viewAny', App\Models\Customer::class)
                <a
                    href="{{ route('admin.customers.index') }}"
                    @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.customers.')])
                    @if (str_starts_with($currentRoute ?? '', 'admin.customers.')) aria-current="page" @endif
                >
                    <svg class="admin-sidebar-icon"><use href="#sidebar-customers"/></svg><span class="admin-sidebar-label">CRM Customers</span>
                </a>
            @endcan
            @can('viewAny', App\Models\Coupon::class)
                <a
                    href="{{ route('admin.coupons.index') }}"
                    @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.coupons.')])
                    @if (str_starts_with($currentRoute ?? '', 'admin.coupons.')) aria-current="page" @endif
                >
                    <svg class="admin-sidebar-icon"><use href="#sidebar-coupons"/></svg><span class="admin-sidebar-label">Coupons</span>
                </a>
            @endcan
            @can('viewAny', App\Models\ProductReview::class)
                <a
                    href="{{ route('admin.reviews.index') }}"
                    @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.reviews.')])
                    @if (str_starts_with($currentRoute ?? '', 'admin.reviews.')) aria-current="page" @endif
                >
                    <svg class="admin-sidebar-icon"><use href="#sidebar-reviews"/></svg><span class="admin-sidebar-label">Product Reviews</span>
                </a>
            @endcan
            @if (auth()->user()->hasPermission(App\Enums\UserPermission::UsePointOfSale))
                <a href="{{ route('pos.register') }}" class="nav-link"><svg class="admin-sidebar-icon"><use href="#sidebar-pos"/></svg><span class="admin-sidebar-label">Point of Sale</span></a>
            @endif

            @can('viewAny', App\Models\WebsiteSetting::class)
                <span class="admin-sidebar-section mt-3">Administration</span>
                <a
                    href="{{ route('admin.settings.edit') }}"
                    @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.settings.')])
                    @if (str_starts_with($currentRoute ?? '', 'admin.settings.')) aria-current="page" @endif
                >
                    <svg class="admin-sidebar-icon"><use href="#sidebar-settings"/></svg><span class="admin-sidebar-label">Website Settings</span>
                </a>
            @endcan

            <span class="admin-sidebar-section mt-3">Insights</span>
            @if (auth()->user()->hasPermission(App\Enums\UserPermission::ViewReports))
                <a href="{{ route('admin.reports.index') }}" @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.reports.')]) @if (str_starts_with($currentRoute ?? '', 'admin.reports.')) aria-current="page" @endif><svg class="admin-sidebar-icon"><use href="#sidebar-reports"/></svg><span class="admin-sidebar-label">Reports</span></a>
            @endif
        </nav>

        <div class="admin-sidebar-footer mt-auto pt-4">
            <div class="small fw-semibold text-white">{{ $websiteBrandName }}</div>
            <div class="small text-white-50">Two-store commerce system</div>
        </div>
    </div>
</aside>
