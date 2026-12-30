@extends('layouts.storefront')

@section('title', $policyTitle.' — '.($websiteBrandName ?? 'Gurniwaz Boutique'))
@section('meta-description', $policyIntro)

@section('content')
    <section class="shop-page policy-page section-pad">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('storefront.home') }}">Home</a>
                <span>/</span>
                <span style="color: var(--ink-primary);">{{ $policyTitle }}</span>
            </nav>

            <div class="policy-hero-banner">
                <div>
                    <span class="eyebrow">{{ $policyEyebrow }}</span>
                    <h1 class="section-heading">{{ $policyTitle }}</h1>
                    <p>{{ $policyIntro }}</p>
                </div>
                <a href="{{ route('storefront.contact') }}" class="btn btn-outline-light btn-sm">Contact Client Care</a>
            </div>

            <div class="policy-layout">
                <article class="checkout-panel policy-card">
                    @if (! empty($policyPartial))
                        @include($policyPartial)
                    @else
                        @foreach ($policySections as $section)
                            <section class="policy-section">
                                <h2>{{ $section['heading'] }}</h2>
                                <p>{{ $section['body'] }}</p>
                                @if (! empty($section['email']))
                                    <ul class="policy-list">
                                        <li>By email: <a href="mailto:{{ $section['email'] }}" class="policy-inline-link">{{ $section['email'] }}</a></li>
                                    </ul>
                                @endif
                            </section>
                        @endforeach
                    @endif
                </article>

                <div class="policy-sidebar">
                    @if (! empty($policyTocPartial))
                        <aside class="checkout-panel policy-aside policy-toc-aside">
                            @include($policyTocPartial)
                        </aside>
                    @endif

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
        </div>
    </section>
@endsection
