public/storefront/assets/css/styles.css
public/storefront/assets/js/store.js
resources/css/admin.css
resources/js/admin.js
resources/views/layouts/storefront.blade.php
resources/views/storefront/checkout.blade.php
resources/views/storefront/collections.blade.php
resources/views/storefront/product-preview.blade.php
routes/web.php
Please commit your changes or stash them before you merge.
Aborting
Updating 006f7b5..c5f130e<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <a href="{{ route('storefront.home') }}" class="brand-logo" style="color: var(--ink-inverse);">
                    @if ($websiteBrandLogoUrl)
                        <img src="{{ $websiteBrandLogoUrl }}" alt="{{ $websiteBrandName }} logo" class="brand-logo-image brand-logo-image-footer" loading="lazy" decoding="async">
                    @else
                        {{ $websiteBrandName }}<span class="brand-dot"></span>
                    @endif
                </a>
                <p>Handcrafted Indian ethnic wear, royal velvet suits, Pakistani phirans, and unstitched heirloom
                    fabrics. Ships across India &amp; worldwide.</p>
            </div>
            <div class="footer-col">
                <h4>Collections</h4>
                <ul>
                    <li><a href="{{ route('storefront.collection', ['collection' => 'womens-collection']) }}">Womens
                            Collection</a></li>
                    <li><a href="{{ route('storefront.collection', ['collection' => 'trending-collection']) }}">Trending
                            Collection</a></li>
                    <li><a href="{{ route('storefront.collection', ['collection' => 'wedding-collection']) }}">Wedding
                            Collection</a></li>
                    <li><a href="{{ route('storefront.collection', ['collection' => 'punjabi-suits']) }}">Punjabi
                            Suits</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Client Care</h4>
                <ul>
                    <li><a href="{{ route('storefront.return-policy') }}">Return Policy</a></li>
                    <li><a href="{{ route('storefront.privacy-policy') }}">Privacy Policy</a></li>
                    <li><a href="{{ route('storefront.terms') }}">Terms &amp; Conditions</a></li>
                </ul>
            </div>
            <div class="footer-col footer-touch-col">
                <h4>Get in Touch</h4>
                <ul class="footer-touch-list">
                    <li>
                        <a href="{{ route('storefront.contact') }}" class="footer-touch-item">
                            <span class="footer-touch-icon" aria-hidden="true">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                                </svg>
                            </span>
                            <span>Contact Us</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://wa.me/918427068009" target="_blank" rel="noopener noreferrer"
                            class="footer-touch-item">
                            <span class="footer-touch-icon" aria-hidden="true">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path
                                        d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                                </svg>
                            </span>
                            <span>+91 84270 68009</span>
                        </a>
                    </li>
                    <li>
                        <a href="mailto:info@gurniwaz.in" class="footer-touch-item">
                            <span class="footer-touch-icon" aria-hidden="true">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path
                                        d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z" />
                                    <polyline points="22,6 12,13 2,6" />
                                </svg>
                            </span>
                            <span>info@gurniwaz.in</span>
                        </a>
                    </li>
                </ul>
                <div class="footer-follow-block">
                    <p class="footer-follow-title">Follow Us</p>
                    <div class="footer-social" aria-label="Social media links">
                        <a href="https://www.instagram.com/gurniwazboutique09981?dmpr=MXB4Y3N2ZHc4Y2Rjcg%3D%3D&amp;utm_source=qr"
                            target="_blank" rel="noopener noreferrer" class="footer-social-link" aria-label="Instagram"
                            title="Instagram">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="2" y="2" width="20" height="20" rx="5" ry="5" />
                                <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" />
                                <line x1="17.5" y1="6.5" x2="17.51" y2="6.5" />
                            </svg>
                        </a>
                        <a href="https://www.facebook.com/share/1F4Rkcs4SN/?mibextid=wwXIfr" target="_blank"
                            rel="noopener noreferrer" class="footer-social-link" aria-label="Facebook" title="Facebook">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z" />
                            </svg>
                        </a>
                        <a href="https://wa.me/918427068009" target="_blank" rel="noopener noreferrer"
                            class="footer-social-link" aria-label="WhatsApp" title="WhatsApp (+91 84270 68009)">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path
                                    d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" />
                            </svg>
                        </a>
                        <a href="https://www.youtube.com/@mandeepgill09981" target="_blank" rel="noopener noreferrer"
                            class="footer-social-link" aria-label="YouTube" title="Gurniwaz Boutique - YouTube">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path
                                    d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z" />
                                <polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02" />
                            </svg>
                        </a>
                    </div>
                </div>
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