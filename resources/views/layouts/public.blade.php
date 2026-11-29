<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head')
</head>
<body class="public-layout">
    <header class="public-header">
        <a class="public-brand" href="{{ route('login') }}" aria-label="SEPAKAT">
            <span class="brand-mark" aria-hidden="true">S</span>
            <span>{{ config('app.name', 'SEPAKAT') }}</span>
        </a>
        <nav class="public-nav" aria-label="{{ __('pages.public.navigation') }}">
            <a href="{{ route('login') }}">{{ __('pages.navigation.login') }}</a>
            <x-button href="{{ route('register') }}" variant="primary" size="sm">{{ __('pages.navigation.register') }}</x-button>
        </nav>
    </header>
    <main class="public-content">
        @if (session('success'))<x-alert type="success">{{ session('success') }}</x-alert>@endif
        @if (session('status'))<x-alert type="info">{{ session('status') }}</x-alert>@endif
        @yield('content')
    </main>
    <footer class="public-footer">
        <span>© {{ now()->year }} SEPAKAT</span>
        <span>{{ __('pages.public.footer') }}</span>
    </footer>
    @stack('scripts')
</body>
</html>
