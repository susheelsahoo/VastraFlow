<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Administration') | {{ $websiteBrandName }}</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body>
    @include('admin.partials.header', ['user' => auth()->user(), 'websiteBrandName' => $websiteBrandName, 'websiteBrandLogoUrl' => $websiteBrandLogoUrl])
    @include('admin.partials.sidebar', ['currentRoute' => request()->route()?->getName(), 'websiteBrandName' => $websiteBrandName])
    @include('admin.partials.content')
</body>
</html>
