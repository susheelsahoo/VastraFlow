<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Point of Sale Preview') | {{ config('app.name') }}</title>
    @vite(['resources/css/pos.css', 'resources/js/pos.js'])
</head>
<body>
    @include('pos.partials.preview-banner')
    @include('pos.partials.header')
    @include('pos.partials.content')
    @include('pos.partials.footer')

    <div class="pos-toast" data-pos-toast role="status" aria-live="polite"></div>
</body>
</html>
