<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <a href="{{ route('storefront.home') }}" class="brand-logo" style="color: var(--ink-inverse);">
                    @if ($websiteBrandLogoUrl)
                        <img src="{{ $websiteBrandLogoUrl }}" alt="{{ $websiteBrandName }} logo" class="brand-logo-image brand-logo-image-footer">
                    @else
                        {{ $websiteBrandName }}<span class="brand-dot"></span>
                    @endif
                </a>
                <div class="footer-social" aria-label="Social media links">
                    <a href="https://www.instagram.com/" target="_blank" rel="noopener noreferrer" class="footer-social-link" aria-label="Instagram" title="Instagram">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="2" y="2" width="20" height="20" rx="5" ry="5"/>
                            <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/>
                            <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/>
                        </svg>
                    </a>
                    <a href="https://www.facebook.com/" target="_blank" rel="noopener noreferrer" class="footer-social-link" aria-label="Facebook" title="Facebook">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>
                        </svg>
                    </a>
                    <a href="https://wa.me/" target="_blank" rel="noopener noreferrer" class="footer-social-link" aria-label="WhatsApp" title="WhatsApp">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                        </svg>
                    </a>
                    <a href="https://www.youtube.com/" target="_blank" rel="noopener noreferrer" class="footer-social-link" aria-label="YouTube" title="YouTube">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/>
                            <polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02"/>
                        </svg>
                    </a>
                </div>
                <p>Handcrafted Indian ethnic wear, royal velvet suits, Pakistani phirans, and unstitched heirloom fabrics. Ships across India &amp; worldwide.</p>
            </div>
            <div class="footer-col">
                <h4>Collections</h4>
                <ul>
                    <li><a href="{{ route('storefront.collection', ['collection' => 'womens-clothing']) }}">Women's Clothing</a></li>
                    <li><a href="{{ route('storefront.collection', ['collection' => 'trending-collection']) }}">Trending Collection</a></li>
                    <li><a href="{{ route('storefront.collection', ['collection' => 'wedding-collection']) }}">Wedding Collection</a></li>
                    <li><a href="{{ route('storefront.collection', ['collection' => 'punjabi-suits']) }}">Punjabi Suits</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Client Care</h4>
                <ul>
                    <li><a href="{{ route('storefront.return-policy') }}">7 Days Return Policy</a></li>
                    <li><a href="{{ route('storefront.privacy-policy') }}">Privacy Policy</a></li>
                    <li><a href="{{ route('storefront.terms') }}">Terms &amp; Conditions</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Boutique</h4>
                <ul>
                    <li><a href="{{ route('storefront.home') }}#story">Our Karigari</a></li>
                    <li><a href="{{ route('storefront.home') }}#lookbook">Bridal Trousseau</a></li>
                    <li><a href="{{ route('storefront.contact') }}">Contact Us</a></li>
                    <li><a href="mailto:care@gurniwaz.in">care@gurniwaz.in</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <span>© 2026 {{ $websiteBrandName }} (gurniwaz.in). All rights reserved.</span>
            <div style="display:flex; align-items:center; gap: 12px;">
                <span style="opacity: 0.75;">India · INR ₹</span>
            </div>
        </div>
    </div>
</footer>
