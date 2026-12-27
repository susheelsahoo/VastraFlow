<div class="modal-overlay" id="quickViewModal" onclick="if(event.target === this) closeQuickView()">
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="qvTitle">
        <button class="modal-close" onclick="closeQuickView()" aria-label="Close quick view">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
        <div class="modal-media">
            <img id="qvImage" src="" alt="" loading="lazy" decoding="async">
            <div class="qv-video-stage" id="qvVideoStage" hidden>
                <video id="qvVideo" preload="none" playsinline></video>
                <button type="button" class="media-play-toggle" id="qvVideoToggle" aria-label="Play product video">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="7 4 20 12 7 20 7 4"/></svg>
                </button>
            </div>
            <button type="button" class="media-nav-btn media-nav-prev" id="qvMediaPrev" aria-label="Previous media" hidden>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
            </button>
            <button type="button" class="media-nav-btn media-nav-next" id="qvMediaNext" aria-label="Next media" hidden>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
            </button>
            <span class="media-slide-pill" id="qvSlideIndicator" hidden></span>
        </div>
        <div class="modal-body">
            <span class="eyebrow" id="qvCategory"></span>
            <h2 id="qvTitle"></h2>
            <div class="product-price" id="qvPrice" style="font-size: 1.2rem;"></div>
            <p id="qvDesc" style="color: var(--ink-secondary); font-size: 0.92rem; line-height: 1.65;"></p>

            <div class="variant-group">
                <label>Shade / Color: <span id="qvSelectedColour"></span></label>
                <div class="variant-pills" id="qvSwatches"></div>
            </div>
            <div class="variant-group">
                <label>Size / Stitching</label>
                <div class="variant-pills" id="qvSizes"></div>
            </div>

            <div class="modal-actions">
                <button class="btn btn-primary" id="qvAddBtn">Add to Bag</button>
                <a href="#" id="qvFullLink" class="btn btn-secondary">Full Details</a>
            </div>
        </div>
    </div>
</div>
