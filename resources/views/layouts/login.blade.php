<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Iniciar sesión' }} - Scholaris</title>
    <link rel="icon" type="image/png" href="{{ \App\Support\BrandAssets::faviconUrl() }}">
    @vite('resources/css/app.css')
    <link rel="stylesheet" href="{{ asset('css/filament/forms/forms.css') }}">
    <link rel="stylesheet" href="{{ asset('css/filament/support/support.css') }}">
    <link rel="stylesheet" href="{{ asset('css/filament/filament/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/scholaris-login.css') }}?v={{ filemtime(public_path('css/scholaris-login.css')) }}">
    @livewireStyles
</head>

<body class="sch-login-body">{{ $slot }}
    @livewireScripts
</body>

</html>
