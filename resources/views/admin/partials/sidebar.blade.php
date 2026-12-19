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

            @can('viewAny', App\Models\Order::class)
                <a
                    href="{{ route('admin.orders.index') }}"
                    @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.orders.')])
                    @if (str_starts_with($currentRoute ?? '', 'admin.orders.')) aria-current="page" @endif
                >
                    Online Orders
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
                    <span>Catalogue</span>
                    <span class="admin-sidebar-chevron" aria-hidden="true"></span>
                </button>
                <div id="catalogueSidebarMenu" @class(['collapse', 'show' => $catalogueIsActive])>
                    <nav class="admin-sidebar-submenu" aria-label="Catalogue navigation">
                        <a
                            href="{{ route('admin.catalogue.index') }}"
                            @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.catalogue.') || (str_starts_with($currentRoute ?? '', 'admin.products.') && ! $productUploadIsActive)])
                            @if (str_starts_with($currentRoute ?? '', 'admin.catalogue.') || (str_starts_with($currentRoute ?? '', 'admin.products.') && ! $productUploadIsActive)) aria-current="page" @endif
                        >
                            Products
                        </a>
                        @can('create', App\Models\Product::class)
                            <a
                                href="{{ route('admin.products.import-form') }}"
                                @class(['nav-link', 'active' => $productUploadIsActive])
                                @if ($productUploadIsActive) aria-current="page" @endif
                            >
                                Upload Products
                            </a>
                        @endcan
                        <a
                            href="{{ route('admin.categories.index') }}"
                            @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.categories.')])
                            @if (str_starts_with($currentRoute ?? '', 'admin.categories.')) aria-current="page" @endif
                        >
                            Categories
                        </a>
                        <a
                            href="{{ route('admin.collections.index') }}"
                            @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.collections.')])
                            @if (str_starts_with($currentRoute ?? '', 'admin.collections.')) aria-current="page" @endif
                        >
                            Collections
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
                    <span>Inventory</span>
                    <span class="admin-sidebar-chevron" aria-hidden="true"></span>
                </button>
                <div id="inventorySidebarMenu" @class(['collapse', 'show' => $inventoryIsActive])>
                    <nav class="admin-sidebar-submenu" aria-label="Inventory navigation">
                        <a
                            href="{{ route('admin.inventory.index') }}"
                            @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.inventory.')])
                            @if (str_starts_with($currentRoute ?? '', 'admin.inventory.')) aria-current="page" @endif
                        >
                            Current Stock
                        </a>
                        <a
                            href="{{ route('admin.stock-movements.index') }}"
                            @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.stock-movements.')])
                            @if (str_starts_with($currentRoute ?? '', 'admin.stock-movements.')) aria-current="page" @endif
                        >
                            Movement History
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
                    Staff Users
                </a>
            @endcan
            @can('viewAny', App\Models\Customer::class)
                <a
                    href="{{ route('admin.customers.index') }}"
                    @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.customers.')])
                    @if (str_starts_with($currentRoute ?? '', 'admin.customers.')) aria-current="page" @endif
                >
                    CRM Customers
                </a>
            @endcan
            @can('viewAny', App\Models\Coupon::class)
                <a
                    href="{{ route('admin.coupons.index') }}"
                    @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.coupons.')])
                    @if (str_starts_with($currentRoute ?? '', 'admin.coupons.')) aria-current="page" @endif
                >
                    Coupons
                </a>
            @endcan
            @can('viewAny', App\Models\ProductReview::class)
                <a
                    href="{{ route('admin.reviews.index') }}"
                    @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.reviews.')])
                    @if (str_starts_with($currentRoute ?? '', 'admin.reviews.')) aria-current="page" @endif
                >
                    Product Reviews
                </a>
            @endcan
            @if (auth()->user()->hasPermission(App\Enums\UserPermission::UsePointOfSale))
                <a href="{{ route('pos.register') }}" class="nav-link">Point of Sale</a>
            @endif

            @can('viewAny', App\Models\WebsiteSetting::class)
                <span class="admin-sidebar-section mt-3">Administration</span>
                <a
                    href="{{ route('admin.settings.edit') }}"
                    @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.settings.')])
                    @if (str_starts_with($currentRoute ?? '', 'admin.settings.')) aria-current="page" @endif
                >
                    Website Settings
                </a>
            @endcan

            <span class="admin-sidebar-section mt-3">Insights</span>
            @if (auth()->user()->hasPermission(App\Enums\UserPermission::ViewReports))
                <a href="{{ route('admin.reports.index') }}" @class(['nav-link', 'active' => str_starts_with($currentRoute ?? '', 'admin.reports.')]) @if (str_starts_with($currentRoute ?? '', 'admin.reports.')) aria-current="page" @endif>Reports</a>
            @endif
        </nav>

        <div class="admin-sidebar-footer mt-auto pt-4">
            <div class="small fw-semibold text-white">{{ $websiteBrandName }}</div>
            <div class="small text-white-50">Two-store commerce system</div>
        </div>
    </div>
</aside>
