@extends('layouts.storefront')

@section('title', 'Contact Us — '.($websiteBrandName ?? 'Gurniwaz Boutique'))
@section('meta-description', 'Reach Gurniwaz Boutique for bridal trousseau inquiries, store visits, sizing help, and client care.')

@php
    $businessEmail = $websiteSetting?->contact_email ?: 'care@gurniwaz.in';
    $businessPhone = $websiteSetting?->contact_phone;
    $businessAddressParts = array_filter([
        $websiteSetting?->address_line_1,
        $websiteSetting?->address_line_2,
        $websiteSetting?->city,
        $websiteSetting?->state,
        $websiteSetting?->postal_code,
        $websiteSetting?->country,
    ]);
@endphp

@section('content')
    <section class="shop-page section-pad">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('storefront.home') }}">Home</a>
                <span>/</span>
                <span style="color: var(--ink-primary);">Contact Us</span>
            </nav>

            <div class="shop-page-heading">
                <div>
                    <span class="eyebrow">Client Care &amp; Boutiques</span>
                    <h1 class="section-heading">Contact Us</h1>
                    <p>Connect with {{ $websiteBrandName ?? 'Gurniwaz Boutique' }} for sizing guidance, custom stitching, or in-store visits.</p>
                </div>
                <a href="{{ route('storefront.collections') }}" class="btn btn-secondary btn-sm">Explore All Collection</a>
            </div>

            <div class="contact-layout">
                <div class="contact-details-col">
                    <article class="checkout-panel contact-card">
                        <span class="eyebrow">Boutique Desk</span>
                        <h2>{{ $websiteBrandName ?? 'Gurniwaz Boutique' }}</h2>
                        <div class="contact-meta-list">
                            <div class="contact-meta-row">
                                <span>Email</span>
                                <a href="mailto:{{ $businessEmail }}">{{ $businessEmail }}</a>
                            </div>
                            @if ($businessPhone)
                                <div class="contact-meta-row">
                                    <span>Phone</span>
                                    <a href="tel:{{ preg_replace('/[^+\d]/', '', $businessPhone) }}">{{ $businessPhone }}</a>
                                </div>
                            @endif
                            @if ($businessAddressParts !== [])
                                <div class="contact-meta-row">
                                    <span>Address</span>
                                    <p>{{ implode(', ', $businessAddressParts) }}</p>
                                </div>
                            @endif
                        </div>
                    </article>

                    @if ($stores->isNotEmpty())
                        <div class="contact-stores-grid">
                            @foreach ($stores as $store)
                                @php
                                    $storeAddressParts = array_filter([
                                        $store->address_line_1,
                                        $store->address_line_2,
                                        $store->city,
                                        $store->state,
                                        $store->postal_code,
                                    ]);
                                @endphp
                                <article class="checkout-panel contact-card">
                                    <span class="eyebrow">{{ $store->code === App\Models\Store::STORE_ONE_CODE ? 'Boutique 01' : 'Boutique 02' }}</span>
                                    <h3>{{ $store->name }}</h3>
                                    <div class="contact-meta-list">
                                        @if ($store->phone)
                                            <div class="contact-meta-row">
                                                <span>Phone</span>
                                                <a href="tel:{{ preg_replace('/[^+\d]/', '', $store->phone) }}">{{ $store->phone }}</a>
                                            </div>
                                        @endif
                                        @if ($store->email)
                                            <div class="contact-meta-row">
                                                <span>Email</span>
                                                <a href="mailto:{{ $store->email }}">{{ $store->email }}</a>
                                            </div>
                                        @endif
                                        <div class="contact-meta-row">
                                            <span>Location</span>
                                            <p>{{ $storeAddressParts !== [] ? implode(', ', $storeAddressParts) : 'Address will be updated in Website Settings.' }}</p>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>

                <section class="checkout-panel contact-form-panel" aria-labelledby="contactFormHeading">
                    <span class="eyebrow">Send a Note</span>
                    <h2 id="contactFormHeading">Client Inquiry</h2>
                    <form id="contactPreviewForm">
                        <div class="form-grid">
                            <div class="form-field">
                                <label for="contactName">Your Name</label>
                                <input type="text" id="contactName" required placeholder="Simran Kaur">
                            </div>
                            <div class="form-field">
                                <label for="contactPhone">Phone / WhatsApp</label>
                                <input type="tel" id="contactPhone" required placeholder="+91 98765 43210">
                            </div>
                            <div class="form-field full">
                                <label for="contactEmail">Email Address</label>
                                <input type="email" id="contactEmail" required placeholder="simran@example.com">
                            </div>
                            <div class="form-field full">
                                <label for="contactMessage">Message</label>
                                <textarea id="contactMessage" rows="4" required placeholder="Ask about sizing, bridal trousseau appointments, or order support..."></textarea>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block" style="margin-top: 20px;">
                            Send Inquiry
                        </button>
                        <p id="contactPreviewFeedback" class="contact-feedback" role="status" aria-live="polite"></p>
                        <p style="font-size: 0.78rem; color: var(--ink-muted); text-align: center; margin-top: 10px;">
                            Client preview only — inquiries are not submitted to a live mailbox yet.
                        </p>
                    </form>
                </section>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    document.getElementById('contactPreviewForm')?.addEventListener('submit', (event) => {
        event.preventDefault();
        const name = document.getElementById('contactName')?.value.trim() || 'Guest';
        const feedback = document.getElementById('contactPreviewFeedback');
        if (feedback) {
            feedback.textContent = `Thank you, ${name}. Preview inquiry noted — please reach us directly at {{ $businessEmail }} for immediate assistance.`;
        }
        event.target.reset();
        if (typeof showToast === 'function') {
            showToast('Inquiry preview noted');
        }
    });
</script>
@endpush
