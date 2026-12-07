<nav class="nav nav-pills gap-2 mb-4" aria-label="Inventory sections">
    <a href="{{ route('admin.inventory.index') }}" @class(['nav-link', 'active' => request()->routeIs('admin.inventory.*')])>
        Current Stock
    </a>
    <a href="{{ route('admin.stock-movements.index') }}" @class(['nav-link', 'active' => request()->routeIs('admin.stock-movements.*')])>
        Movement History
    </a>
</nav>
