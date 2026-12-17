@extends('layouts.storefront')

@section('title', 'Page Not Found — '.($websiteBrandName ?? 'Gurniwaz Boutique'))
@section('meta-description', 'The page you are looking for could not be found. Explore the latest collections at '.($websiteBrandName ?? 'Gurniwaz Boutique').'.')

@section('content')
    <section class="section-pad" style="min-height: 52vh; display: grid; place-items: center; text-align: center;">
        <div class="container" style="max-width: 680px;">
            <span class="eyebrow">A little detour</span>
            <p aria-hidden="true" style="font-family: var(--font-display); font-size: clamp(5rem, 18vw, 10rem); line-height: 0.9; color: var(--accent-terracotta); margin: 18px 0;">404</p>
            <h1 class="section-heading">This page has wandered off</h1>
            <p class="section-subtitle" style="margin: 18px auto 30px;">The page you’re looking for may have moved or is no longer available. Let’s find something beautiful instead.</p>
            <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 12px;">
                <a href="{{ route('storefront.home') }}" class="btn btn-primary">Back to home</a>
                <a href="{{ route('storefront.collections') }}" class="btn btn-secondary">Explore collections</a>
            </div>
        </div>
    </section>
@endsection
