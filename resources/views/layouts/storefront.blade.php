<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <base href="{{ asset('storefront') }}/">
    <title>@yield('title', $websiteMetaTitle ?: $websiteBrandName)</title>
    <meta name="application-name" content="{{ $websiteBrandName }}">
    <meta property="og:site_name" content="{{ $websiteBrandName }}">
    @hasSection('meta-description')
        <meta name="description" content="@yield('meta-description')">
    @elseif ($websiteMetaDescription)
        <meta name="description" content="{{ $websiteMetaDescription }}">
    @endif
    @if ($websiteBrandLogoUrl)
        <meta property="og:image" content="{{ $websiteBrandLogoUrl }}">
        <link rel="icon" href="{{ $websiteBrandLogoUrl }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('storefront/assets/css/styles.css') }}?v=65">
    @stack('styles')
</head>

<body>
    @include('storefront.partials.preview-banner')
    @include('storefront.partials.header')
    @include('storefront.partials.content')
    @include('storefront.partials.footer')
    @include('storefront.partials.cart-drawer')

    @stack('overlays')

    @stack('catalogue-data')
    <script src="{{ asset('storefront/assets/js/store.js') }}?v=25"></script>
    @stack('scripts')
</body>

</html>
