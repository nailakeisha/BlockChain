<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head')
</head>
<body class="dashboard-body" data-preference-user="{{ auth()->user()?->user_id }}">
    <div class="dashboard-shell">
        <aside class="dashboard-sidebar" aria-label="Navigasi utama">
            <a class="dashboard-brand" href="{{ auth()->user()?->role === 'vendor' ? route('vendor.dashboard') : route('dashboard') }}" aria-label="SEPAKAT dashboard">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="M7 3.75h7.2L19 8.6v11.65H7a2 2 0 0 1-2-2v-12.5a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                        <path d="M14 4v5h5M9 13h6m-6 3h6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <span>SEPAKAT</span>
            </a>

            <div class="nav-section-label">{{ __('pages.navigation.main_menu') }}</div>
            <nav class="dashboard-nav">
                @if (auth()->user()?->role === 'vendor')
                    <a class="nav-link {{ request()->routeIs('vendor.dashboard') ? 'is-active' : '' }}" href="{{ route('vendor.dashboard') }}" aria-label="Dashboard Vendor" @if (request()->routeIs('vendor.dashboard')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 1 0 9 9h-9V3Zm2 0v7h7a9 9 0 0 0-7-7Z"/></svg>
                        <span>{{ __('pages.navigation.vendor_dashboard') }}</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('vendor.contracts*') ? 'is-active' : '' }}" href="{{ route('vendor.contracts') }}" aria-label="Kontrak Masuk" @if (request()->routeIs('vendor.contracts*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l4 4v14H6zM14 3v5h5M9 12h7m-7 4h7"/></svg>
                        <span>{{ __('pages.navigation.incoming_contracts') }}</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('vendor.payments*') ? 'is-active' : '' }}" href="{{ route('vendor.payments') }}" aria-label="Pembayaran Diterima" @if (request()->routeIs('vendor.payments*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 2.64-6.36L3 8M3 3v5h5m4-1v5l3 2"/></svg>
                        <span>{{ __('pages.navigation.payments_received') }}</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('vendor.catalog*') ? 'is-active' : '' }}" href="{{ route('vendor.catalog') }}" aria-label="Katalog Produk" @if (request()->routeIs('vendor.catalog*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16v16H4zM4 9h16M9 9v11"/></svg>
                        <span>{{ __('pages.navigation.catalog') }}</span>
                    </a>
                @else
                    <a class="nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}" aria-label="Dashboard" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 1 0 9 9h-9V3Zm2 0v7h7a9 9 0 0 0-7-7Z"/></svg>
                        <span>{{ __('pages.navigation.dashboard') }}</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('vendors.*') ? 'is-active' : '' }}" href="{{ route('vendors.index') }}" aria-label="Direktori Vendor" @if (request()->routeIs('vendors.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 10h.01M15 10h.01M9 14h.01M15 14h.01M10 21v-4h4v4"/></svg>
                        <span>{{ __('pages.navigation.vendor_directory') }}</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('contracts.*') ? 'is-active' : '' }}" href="{{ route('contracts.index') }}" aria-label="Kontrak Saya" @if (request()->routeIs('contracts.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l4 4v14H6zM14 3v5h5M9 12h7m-7 4h7"/></svg>
                        <span>{{ __('pages.navigation.my_contracts') }}</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('payments.*') ? 'is-active' : '' }}" href="{{ route('payments.index') }}" aria-label="Riwayat Pembayaran" @if (request()->routeIs('payments.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 2.64-6.36L3 8M3 3v5h5m4-1v5l3 2"/></svg>
                        <span>{{ __('pages.navigation.payment_history') }}</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('verification.*') ? 'is-active' : '' }}" href="{{ route('verification.show') }}" aria-label="Verifikasi" @if (request()->routeIs('verification.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.6 9a2.5 2.5 0 1 1 4.5 1.5c-1.1 1.2-2.1 1.5-2.1 3M12 17h.01"/></svg>
                        <span>{{ __('pages.navigation.verification') }}</span>
                    </a>
                @endif
            </nav>

            @if (auth()->user()?->role !== 'vendor')
                <div class="nav-section-label">{{ __('pages.navigation.account') }}</div>
                <nav class="dashboard-nav dashboard-nav-account">
                    <a class="nav-link {{ request()->routeIs('business.profile*') ? 'is-active' : '' }}" href="{{ route('business.profile') }}" aria-label="{{ __('pages.navigation.business_profile') }}" @if (request()->routeIs('business.profile*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10h16v10H4zM8 10V7h8v3M2.5 13h19M10 13v2h4v-2"/></svg><span>Profil Bisnis</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('settings.*') ? 'is-active' : '' }}" href="{{ route('settings.index') }}" aria-label="{{ __('pages.navigation.settings') }}" @if (request()->routeIs('settings.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 1.2 2.5 2.7.4.4 2.7 2.5 1.4-.8 2.6.8 2.6-2.5 1.4-.4 2.7-2.7.4L12 22l-1.2-2.5-2.7-.4-.4-2.7-2.5-1.4.8-2.6-.8-2.6 2.5-1.4.4-2.7 2.7-.4L12 3Z"/><circle cx="12" cy="12" r="3"/></svg><span>Pengaturan</span>
                    </a>
                </nav>
            @else
                <div class="nav-section-label">{{ __('pages.navigation.account') }}</div>
                <nav class="dashboard-nav dashboard-nav-account">
                    <a class="nav-link {{ request()->routeIs('vendor.settings*') ? 'is-active' : '' }}" href="{{ route('vendor.settings') }}" aria-label="{{ __('pages.navigation.store_settings') }}" @if (request()->routeIs('vendor.settings*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 1.2 2.5 2.7.4.4 2.7 2.5 1.4-.8 2.6.8 2.6-2.5 1.4-.4 2.7-2.7.4L12 22l-1.2-2.5-2.7-.4-.4-2.7-2.5-1.4.8-2.6-.8-2.6 2.5-1.4.4-2.7 2.7-.4L12 3Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <span>{{ __('pages.navigation.store_settings') }}</span>
                    </a>
                </nav>
            @endif

            <div class="sidebar-account">
                @auth
                    <span class="account-avatar" aria-label="Foto profil belum diatur">{{ mb_strtoupper(mb_substr(auth()->user()->user_name, 0, 1)) }}</span>
                    <span class="account-copy"><strong>{{ auth()->user()->user_name }}</strong><small>{{ \App\Support\StatusPresenter::label(auth()->user()->role) }}</small></span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-button variant="ghost" size="sm" type="submit" class="logout-button" aria-label="{{ __('pages.navigation.logout') }}">↪</x-button>
                    </form>
                @else
                    <span class="account-avatar" aria-hidden="true">T</span>
                    <span class="account-copy"><strong>Pratinjau Tamu</strong><small>Masuk untuk mengelola kontrak</small></span>
                    <a class="guest-login-link" href="{{ route('login') }}">Masuk</a>
                @endauth
            </div>
        </aside>

        <div class="dashboard-main">
            <header class="dashboard-topbar">
                @auth
                    <form class="search-box" method="GET" action="{{ auth()->user()->role === 'vendor' ? route('vendor.contracts') : route('contracts.index') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.3"/><path d="m16 16 4 4"/></svg>
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('pages.navigation.search') }}" aria-label="{{ __('pages.navigation.search') }}">
                    </form>
                @else
                    <div class="search-box search-box-disabled" aria-label="{{ __('pages.navigation.search_signed_out') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.3"/><path d="m16 16 4 4"/></svg>
                        <span>{{ __('pages.navigation.search_signed_out') }}</span>
                    </div>
                @endauth
                <div class="topbar-actions">
                    @auth
                        <x-button variant="ghost" size="sm" class="topbar-icon-button" aria-label="{{ __('pages.navigation.notifications') }}" disabled>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                            <span class="notification-dot" aria-hidden="true"></span>
                        </x-button>
                        <x-button variant="ghost" size="sm" class="topbar-icon-button" aria-label="{{ __('pages.navigation.help') }}" disabled>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.6 9a2.5 2.5 0 1 1 4.5 1.5c-1.1 1.2-2.1 1.5-2.1 3M12 17h.01"/></svg>
                        </x-button>
                        <a class="profile-avatar" href="{{ auth()->user()->role === 'vendor' ? route('vendor.settings') : route('profile.show') }}" title="Lihat profil {{ auth()->user()->user_name }}" aria-label="Buka profil {{ auth()->user()->user_name }}">
                            {{ mb_strtoupper(mb_substr(auth()->user()->user_name, 0, 1)) }}
                        </a>
                    @else
                        <x-button href="{{ route('login') }}" variant="primary" size="sm">{{ __('pages.navigation.login') }}</x-button>
                        <x-button href="{{ route('register') }}" variant="ghost" size="sm" class="topbar-register">{{ __('pages.navigation.register') }}</x-button>
                    @endauth
                </div>
            </header>

            <main class="dashboard-content">
                @if (session('success'))
                    <x-alert type="success" class="flash-message">{{ session('success') }}</x-alert>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
