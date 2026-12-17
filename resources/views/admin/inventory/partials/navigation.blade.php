<nav class="inventory-section-nav mb-4" aria-label="Inventory sections">
    <a href="{{ route('admin.inventory.index') }}" @class(['nav-link', 'active' => request()->routeIs('admin.inventory.*')])>
        <span aria-hidden="true">ST</span>
        <span><strong>Current Stock</strong><small>Quantities and alerts</small></span>
    </a>
    <a href="{{ route('admin.stock-movements.index') }}" @class(['nav-link', 'active' => request()->routeIs('admin.stock-movements.*')])>
        <span aria-hidden="true">MV</span>
        <span><strong>Movement History</strong><small>Immutable stock ledger</small></span>
    </a>
</nav>
