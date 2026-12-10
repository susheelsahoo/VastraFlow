<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'POS Login') | {{ config('app.name') }}</title>
    @vite(['resources/css/pos.css', 'resources/js/pos-auth.js'])
</head>
<body class="pos-login-page">
    @yield('content')
</body>
</html>
