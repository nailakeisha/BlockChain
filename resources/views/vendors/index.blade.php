@extends('layouts.sepakat')

@section('title', __('pages.vendors.title'))

@section('content')
    <section class="welcome-row">
        <div><h1>{{ __('pages.vendors.heading') }}</h1><p>{{ __('pages.vendors.description') }}</p></div>
        <span class="directory-result-count">{{ __('pages.vendors.count', ['count' => number_format($vendors->total())]) }}</span>
    </section>

    <section class="vendor-directory-panel" aria-label="{{ __('pages.vendors.directory') }}">
        <form class="directory-search-form" method="GET" action="{{ route('vendors.index') }}">
            <label class="directory-search">
                <span class="sr-only">{{ __('pages.vendors.search') }}</span>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.3"/><path d="m16 16 4 4"/></svg>
                <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('pages.vendors.search_placeholder') }}">
            </label>
            @if ($selectedCategory !== '')
                <input type="hidden" name="category" value="{{ $selectedCategory }}">
            @endif
            <x-button type="submit" variant="primary" size="sm">{{ __('pages.vendors.submit_search') }}</x-button>
        </form>

        <nav class="vendor-category-filters" aria-label="Filter vendor berdasarkan kategori">
            <a class="{{ $selectedCategory === '' ? 'is-selected' : '' }}" href="{{ route('vendors.index', array_filter(['q' => $search], fn ($value) => $value !== '')) }}">{{ __('pages.vendors.all') }}</a>
            @foreach ($categories as $category)
                <a class="{{ $selectedCategory === $category ? 'is-selected' : '' }}" href="{{ route('vendors.index', array_filter(['q' => $search, 'category' => $category], fn ($value) => $value !== '')) }}">{{ $category }}</a>
            @endforeach
        </nav>

        <div class="vendor-directory-grid">
            @forelse ($vendors as $vendor)
                @php($vendorName = $vendor->business_name ?: $vendor->user_name)
                <article class="vendor-directory-card">
                    <div class="vendor-directory-card-top">
                        <span class="vendor-directory-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($vendorName, 0, 1)) }}</span>
                        <x-status-badge :status="$vendor->verification_status" />
                    </div>
                    <h2>{{ $vendorName }}</h2>
                    <p class="vendor-directory-category">{{ $vendor->business_category ?: __('pages.vendors.category_missing') }}</p>
                    <div class="vendor-directory-address">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2.3"/></svg>
                        <span>{{ $vendor->business_address ?: __('pages.vendors.location_missing') }}</span>
                    </div>
                    <div class="vendor-directory-card-footer">
                        <span>{{ __('pages.vendors.listed_vendor') }}</span>
                        @if (auth()->user()->role === 'client')
                            <x-button href="{{ route('contracts.create', ['vendor_id' => $vendor->user_id]) }}" variant="secondary" size="sm">{{ __('pages.vendors.select') }}</x-button>
                        @endif
                    </div>
                </article>
            @empty
                <div class="empty-state vendor-directory-empty">
                    <span class="empty-icon" aria-hidden="true">⌕</span>
                    <strong>{{ $search !== '' || $selectedCategory !== '' ? __('pages.vendors.no_match') : __('pages.vendors.none') }}</strong>
                    <span>{{ $search !== '' || $selectedCategory !== '' ? __('pages.vendors.try_again') : __('pages.vendors.not_available') }}</span>
                    @if ($search !== '' || $selectedCategory !== '')
                        <x-button href="{{ route('vendors.index') }}" variant="ghost">{{ __('pages.vendors.clear') }}</x-button>
                    @endif
                </div>
            @endforelse
        </div>

        @if ($vendors->hasPages())
            <div class="contracts-pagination">
                <span>{{ __('pages.vendors.showing', ['from' => $vendors->firstItem(), 'to' => $vendors->lastItem(), 'total' => $vendors->total()]) }}</span>
                {{ $vendors->links() }}
            </div>
        @endif
    </section>
@endsection
