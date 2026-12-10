<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <a href="{{ route('storefront.home') }}" class="brand-logo" style="color: var(--ink-inverse);">
                    Gurniwaz<span class="brand-dot"></span>
                </a>
                <p>Handcrafted Indian ethnic wear, royal velvet suits, Pakistani phirans, and unstitched heirloom fabrics. Ships across India &amp; worldwide.</p>
            </div>
            <div class="footer-col">
                <h4>Collections</h4>
                <ul>
                    <li><a href="{{ route('storefront.home') }}#collection">All Collection</a></li>
                    <li><a href="{{ route('storefront.home') }}#collection" onclick="setCategoryFilter('Stitched')">Stitched Suits &amp; Anarkali</a></li>
                    <li><a href="{{ route('storefront.home') }}#collection" onclick="setCategoryFilter('Unstitched Suits')">Unstitched Suits</a></li>
                    <li><a href="{{ route('storefront.home') }}#collection" onclick="setCategoryFilter('Pakistani Collection')">Pakistani Collection</a></li>
                    <li><a href="{{ route('storefront.home') }}#collection" onclick="setCategoryFilter('Co-ord Sets')">Kaftans &amp; Co-ord Sets</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Client Care</h4>
                <ul>
                    <li><a href="{{ route('storefront.checkout') }}">Prepaid Shipping &amp; Checkout</a></li>
                    <li><a href="{{ route('storefront.product', ['id' => 'asmaira-velvet-suit']) }}">Featured Velvet Suit</a></li>
                    <li><a href="{{ route('storefront.home') }}#story">Size Guide &amp; Custom Fit</a></li>
                    <li><a href="{{ route('storefront.home') }}#story">7-Day Exchange Policy</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Boutique</h4>
                <ul>
                    <li><a href="{{ route('storefront.home') }}#story">Our Karigari</a></li>
                    <li><a href="{{ route('storefront.home') }}#lookbook">Bridal Trousseau</a></li>
                    <li><a href="{{ route('storefront.home') }}#newsletterForm">WhatsApp Concierge</a></li>
                    <li><a href="mailto:care@gurniwaz.in">care@gurniwaz.in</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <span>© 2026 Gurniwaz Couture (gurniwaz.in). Client Preview Storefront.</span>
            <div style="display:flex; align-items:center; gap: 12px;">
                <label for="currencySelect" style="opacity:0.75;">Country/Currency:</label>
                <select id="currencySelect" class="currency-select">
                    <option value="INR">India (INR ₹)</option>
                    <option value="USD">United States (USD $)</option>
                    <option value="GBP">United Kingdom (GBP £)</option>
                    <option value="AED">UAE (AED)</option>
                </select>
            </div>
        </div>
    </div>
</footer>
