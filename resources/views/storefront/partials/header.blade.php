<header class="site-header">
    <div class="container header-inner">
        <button class="icon-btn mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle navigation menu" aria-expanded="false">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>

        <a href="{{ route('storefront.home') }}" class="brand-logo">
            @if ($websiteBrandLogoUrl)
                <img src="{{ $websiteBrandLogoUrl }}" alt="{{ $websiteBrandName }} logo" class="brand-logo-image">
            @else
                {{ $websiteBrandName }}<span class="brand-dot"></span>
            @endif
        </a>

        <nav class="nav-links" id="mainNavLinks" aria-label="Main navigation">
            <a href="{{ route('storefront.home') }}" @class(['active' => request()->routeIs('storefront.home')])>Home</a>
            <a href="{{ route('storefront.collection', ['collection' => 'womens-collection']) }}" @class(['active' => request()->route('collection') === 'womens-collection'])>Womens Collection</a>
            <a href="{{ route('storefront.collection', ['collection' => 'trending-collection']) }}" @class(['active' => request()->route('collection') === 'trending-collection'])>Trending Collection</a>
            <a href="{{ route('storefront.collection', ['collection' => 'wedding-collection']) }}" @class(['active' => request()->route('collection') === 'wedding-collection'])>Wedding Collection</a>
            <a href="{{ route('storefront.collection', ['collection' => 'punjabi-suits']) }}" @class(['active' => request()->route('collection') === 'punjabi-suits'])>Punjabi Suits</a>
            <a href="{{ route('storefront.contact') }}" @class(['active' => request()->routeIs('storefront.contact')])>Contact Us</a>
        </nav>

        <div class="header-actions">
            <button class="icon-btn" id="searchToggleBtn" aria-label="Search catalog">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </button>

            <a href="{{ route('storefront.home') }}#collection" class="icon-btn" aria-label="Saved wishlist items" onclick="showToast('Heart any ensemble to save it to your wishlist')">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                <span class="badge-count empty" data-wishlist-count>0</span>
            </a>

            @auth('customer')
                <a href="{{ route('customer.account') }}" class="icon-btn account-nav-btn" aria-label="Customer account" title="My Account">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <span class="account-nav-label">Account</span>
                </a>
            @else
                <a href="{{ route('customer.login') }}" class="icon-btn account-nav-btn" aria-label="Sign in" title="Sign in">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <span class="account-nav-label">Sign in</span>
                </a>
            @endauth

            <button class="cart-trigger" data-checkout-url="{{ route('storefront.checkout') }}" onclick="openCartDrawer()" aria-label="Open shopping bag">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                <span class="cart-trigger-label">Bag</span>
                <span class="cart-trigger-count" data-cart-count>0</span>
            </button>
        </div>
    </div>

    <div class="search-bar-panel" id="searchBarPanel" data-catalogue-url="{{ route('storefront.catalogue') }}" data-collections-url="{{ route('storefront.collections') }}">
        <div class="container search-bar-inner">
            <div class="search-input-wrap">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="search" id="catalogSearchInput" placeholder="Search velvet suits, Pakistani phiran, Anarkali, kaftans, cotton suits..." autocomplete="off">
            </div>
            <button type="button" class="btn btn-secondary btn-sm" id="searchCloseBtn">Close</button>
        </div>
        <div class="container header-search-results" id="headerSearchResults" hidden></div>
    </div>
</header>
