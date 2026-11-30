<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
@if (isset($pageTitle))
    <title>{{ $pageTitle }}</title>
@else
    <title>@yield('title', config('app.name', 'SEPAKAT'))</title>
@endif
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
<link rel="icon" type="image/svg+xml" href="{{ asset('logo-sepakat.svg') }}">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('logo-sepakat-32.png') }}">
<link rel="icon" type="image/png" sizes="16x16" href="{{ asset('logo-sepakat-16.png') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
@vite(['resources/css/app.css', 'resources/js/app.js'])
@stack('head')
