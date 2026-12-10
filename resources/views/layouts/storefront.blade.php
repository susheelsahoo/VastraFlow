<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <base href="{{ asset('storefront') }}/">
    <title>@yield('title', 'Gurniwaz Couture')</title>
    @hasSection('meta-description')
        <meta name="description" content="@yield('meta-description')">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('storefront/assets/css/styles.css') }}?v=3">
    @stack('styles')
</head>
<body>
    @include('storefront.partials.preview-banner')
    @include('storefront.partials.header')
    @include('storefront.partials.content')
    @include('storefront.partials.footer')
    @include('storefront.partials.cart-drawer')

    @stack('overlays')

    <script src="{{ asset('storefront/assets/js/store.js') }}?v=3"></script>
    @stack('scripts')
</body>
</html>
