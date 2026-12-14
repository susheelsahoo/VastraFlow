@extends('layouts.storefront')

@section('title', $policyTitle.' — '.($websiteBrandName ?? 'Gurniwaz Boutique'))
@section('meta-description', $policyIntro)

@section('content')
    <section class="shop-page section-pad">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('storefront.home') }}">Home</a>
                <span>/</span>
                <span style="color: var(--ink-primary);">{{ $policyTitle }}</span>
            </nav>

            <div class="shop-page-heading">
                <div>
                    <span class="eyebrow">{{ $policyEyebrow }}</span>
                    <h1 class="section-heading">{{ $policyTitle }}</h1>
                    <p>{{ $policyIntro }}</p>
                </div>
                <a href="{{ route('storefront.contact') }}" class="btn btn-secondary btn-sm">Contact Client Care</a>
            </div>

            <div class="policy-layout">
                <article class="checkout-panel policy-card">
                    @foreach ($policySections as $section)
                        <section class="policy-section">
                            <h2>{{ $section['heading'] }}</h2>
                            <p>{{ $section['body'] }}</p>
                        </section>
                    @endforeach
                </article>

                <aside class="checkout-panel policy-aside">
                    <span class="eyebrow">Client Care Policies</span>
                    <h3>Quick Links</h3>
                    <ul class="policy-links">
                        <li><a href="{{ route('storefront.return-policy') }}" @class(['active' => request()->routeIs('storefront.return-policy')])>7 Days Return Policy</a></li>
                        <li><a href="{{ route('storefront.privacy-policy') }}" @class(['active' => request()->routeIs('storefront.privacy-policy')])>Privacy Policy</a></li>
                        <li><a href="{{ route('storefront.terms') }}" @class(['active' => request()->routeIs('storefront.terms')])>Terms &amp; Conditions</a></li>
                        <li><a href="{{ route('storefront.contact') }}">Contact Us</a></li>
                    </ul>
                    <p class="policy-contact-note">
                        Need help with an order? Email <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>.
                    </p>
                </aside>
            </div>
        </div>
    </section>
@endsection
