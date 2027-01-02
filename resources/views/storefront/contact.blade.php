@extends('layouts.storefront')

@section('title', 'Contact Us — '.($websiteBrandName ?? 'Gurniwaz Boutique'))
@section('meta-description', 'Reach Gurniwaz Boutique for bridal trousseau inquiries, store visits, sizing help, and client care.')

@php
    $businessEmail = $websiteSetting?->contact_email ?: 'info@gurniwaz.in';
    $businessPhone = $websiteSetting?->contact_phone;
    $displayPhone = $businessPhone ?: '+91 84270 68009';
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
    <section class="shop-page policy-page section-pad">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('storefront.home') }}">Home</a>
                <span>/</span>
                <span style="color: var(--ink-primary);">Contact Us</span>
            </nav>

            <div class="policy-hero-banner">
                <div>
                    <span class="eyebrow">Gurniwaz Boutique</span>
                    <h1 class="section-heading">Contact Us</h1>
                    <p>Have a question about an outfit, sizing, stitching, or your order? Message our team and we will be happy to help.</p>
                </div>
                <a href="{{ route('storefront.collections') }}" class="btn btn-outline-light btn-sm">Explore Collections</a>
            </div>

            <div class="contact-layout">
                <div class="contact-details-col">
                    <article class="checkout-panel contact-card contact-card--featured">
                        <span class="eyebrow">Customer Support</span>
                        <h2>{{ $websiteBrandName ?? 'Gurniwaz Boutique' }}</h2>
                        <p class="contact-card-lead">Get in touch for order updates, stitching enquiries, or store visit directions.</p>
                        <div class="contact-meta-list">
                            <div class="contact-meta-row">
                                <span>Email</span>
                                <a href="mailto:{{ $businessEmail }}">{{ $businessEmail }}</a>
                            </div>
                            <div class="contact-meta-row">
                                <span>Phone / WhatsApp</span>
                                <a href="tel:{{ preg_replace('/[^+\d]/', '', $displayPhone) }}">{{ $displayPhone }}</a>
                            </div>
                            <div class="contact-meta-row">
                                <span>Address</span>
                                <p>{{ ($websiteSetting?->address_line_1 || $websiteSetting?->city) ? implode(', ', $businessAddressParts) : 'Vpo Mallu Nangal, Amritsar, Punjab 143101' }}</p>
                            </div>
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

                <section class="checkout-panel contact-form-panel" id="contact-inquiry" aria-labelledby="contactFormHeading">
                    <span class="eyebrow">Send a Note</span>
                    <h2 id="contactFormHeading">Client Inquiry</h2>
                    <p class="contact-card-lead">Share your inquiry below and our boutique team will respond promptly.</p>
                    <div id="contactFormStatus" aria-live="polite">
                        @if (session('contact_submission_status') === 'sent')
                            <div class="account-status" role="status">Thank you. Your inquiry was saved, and we sent a confirmation to your email.</div>
                        @elseif (session('contact_submission_status') === 'saved_email_failed')
                            <div class="contact-alert-warning" role="status">Your inquiry was saved, but one or more email notifications could not be sent. Please contact us at {{ $businessEmail }}.</div>
                        @endif
                    </div>
                    <form id="contactInquiryForm" method="POST" action="{{ route('storefront.contact.store') }}">
                        @csrf
                        <div class="form-grid">
                            <div class="form-field">
                                <label for="contactName">Your Name</label>
                                <input type="text" id="contactName" name="name" value="{{ old('name') }}" maxlength="120" required placeholder="Enter your name" class="@error('name') is-invalid @enderror">
                                <small class="text-danger" data-error-for="name">@error('name'){{ $message }}@enderror</small>
                            </div>
                            <div class="form-field">
                                <label for="contactPhone">Phone / WhatsApp</label>
                                <input type="tel" id="contactPhone" name="phone" value="{{ old('phone') }}" minlength="8" maxlength="20" pattern="[+\d\s()-]+" title="Enter a valid phone number (8–20 digits)" inputmode="tel" required placeholder="+91 98765 43210" class="@error('phone') is-invalid @enderror">
                                <small class="text-danger" data-error-for="phone">@error('phone'){{ $message }}@enderror</small>
                            </div>
                            <div class="form-field full">
                                <label for="contactEmail">Email Address</label>
                                <input type="email" id="contactEmail" name="email" value="{{ old('email') }}" maxlength="254" required placeholder="Enter your email address" class="@error('email') is-invalid @enderror">
                                <small class="text-danger" data-error-for="email">@error('email'){{ $message }}@enderror</small>
                            </div>
                            <div class="form-field full">
                                <label for="contactMessage">Message</label>
                                <textarea id="contactMessage" name="message" rows="4" minlength="10" maxlength="5000" required placeholder="Ask about sizing, bridal trousseau appointments, or order support..." class="@error('message') is-invalid @enderror">{{ old('message') }}</textarea>
                                <small class="text-danger" data-error-for="message">@error('message'){{ $message }}@enderror</small>
                            </div>
                        </div>
                        <button type="submit" id="contactSubmitBtn" class="btn btn-primary btn-block" style="margin-top: 20px;">
                            Send Inquiry
                        </button>
                    </form>
                </section>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('contactInquiryForm');
    if (!form) return;

    const statusContainer = document.getElementById('contactFormStatus');
    const submitBtn = document.getElementById('contactSubmitBtn');
    const defaultBtnText = submitBtn ? submitBtn.textContent.trim() : 'Send Inquiry';

    const clearErrors = () => {
        form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        form.querySelectorAll('[data-error-for]').forEach((el) => {
            el.textContent = '';
        });
    };

    form.querySelectorAll('input, textarea').forEach((field) => {
        field.addEventListener('input', () => {
            field.classList.remove('is-invalid');
            const errEl = form.querySelector(`[data-error-for="${field.name}"]`);
            if (errEl) errEl.textContent = '';
        });
    });

    const showStatus = (message, isWarning = false) => {
        if (!statusContainer) return;
        statusContainer.textContent = '';
        const box = document.createElement('div');
        box.className = isWarning ? 'contact-alert-warning' : 'account-status';
        box.setAttribute('role', 'status');
        box.textContent = message;
        statusContainer.appendChild(box);
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearErrors();

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Sending...';
        }

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(form),
                credentials: 'same-origin',
            });

            const payload = await response.json().catch(() => ({}));

            if (response.status === 422 && payload.errors) {
                Object.entries(payload.errors).forEach(([field, messages]) => {
                    const input = form.querySelector(`[name="${field}"]`);
                    const errorEl = form.querySelector(`[data-error-for="${field}"]`);
                    if (input) input.classList.add('is-invalid');
                    if (errorEl && Array.isArray(messages) && messages.length > 0) {
                        errorEl.textContent = messages[0];
                    }
                });
                return;
            }

            if (!response.ok) {
                showStatus(payload.message || 'Unable to submit your inquiry right now. Please try again.', true);
                return;
            }

            showStatus(
                payload.message || 'Thank you. Your inquiry was saved, and we sent a confirmation to your email.',
                payload.status === 'saved_email_failed'
            );
            form.reset();
        } catch (error) {
            showStatus('Unable to send your inquiry right now. Please check your connection and try again.', true);
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = defaultBtnText;
            }
        }
    });
});
</script>
@endpush
