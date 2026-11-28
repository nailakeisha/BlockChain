@extends('layouts.sepakat')

@section('title', 'Vendor Directory - SEPAKAT')

@section('content')
    <section class="welcome-row">
        <div>
            <h1>Vendor Directory</h1>
            <p>Discover businesses in the SEPAKAT marketplace.</p>
        </div>
        <span class="directory-result-count">{{ number_format($vendors->total()) }} vendors</span>
    </section>

    <section class="vendor-directory-panel" aria-label="Vendor directory">
        <form class="directory-search-form" method="GET" action="{{ route('vendors.index') }}">
            <label class="directory-search">
                <span class="sr-only">Search vendors</span>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.3"/><path d="m16 16 4 4"/></svg>
                <input type="search" name="q" value="{{ $search }}" placeholder="Search business, category, or location">
            </label>
            @if ($selectedCategory !== '')
                <input type="hidden" name="category" value="{{ $selectedCategory }}">
            @endif
            <button class="filter-button" type="submit">Search</button>
        </form>

        <nav class="vendor-category-filters" aria-label="Filter vendors by category">
            <a class="{{ $selectedCategory === '' ? 'is-selected' : '' }}" href="{{ route('vendors.index', array_filter(['q' => $search], fn ($value) => $value !== '')) }}">All vendors</a>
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
                        <span class="verification-badge verification-{{ $vendor->verification_status }}">{{ ucfirst($vendor->verification_status) }}</span>
                    </div>
                    <h2>{{ $vendorName }}</h2>
                    <p class="vendor-directory-category">{{ $vendor->business_category ?: 'Category not provided' }}</p>
                    <div class="vendor-directory-address">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2.3"/></svg>
                        <span>{{ $vendor->business_address ?: 'Location not provided' }}</span>
                    </div>
                    <div class="vendor-directory-card-footer">
                        <span>SEPAKAT Vendor</span>
                        @if (auth()->user()->role === 'client')
                            <a class="vendor-select-button" href="{{ route('contracts.create', ['vendor_id' => $vendor->user_id]) }}">Pilih Vendor</a>
                        @endif
                    </div>
                </article>
            @empty
                <div class="empty-state vendor-directory-empty">
                    <span class="empty-icon" aria-hidden="true">⌕</span>
                    <strong>{{ $search !== '' || $selectedCategory !== '' ? 'No vendors match these filters' : 'No vendors listed yet' }}</strong>
                    <span>{{ $search !== '' || $selectedCategory !== '' ? 'Try another search or category.' : 'Vendor businesses will appear here when available.' }}</span>
                    @if ($search !== '' || $selectedCategory !== '')
                        <a class="text-action" href="{{ route('vendors.index') }}">Clear filters</a>
                    @endif
                </div>
            @endforelse
        </div>

        @if ($vendors->hasPages())
            <div class="contracts-pagination">
                <span>Showing {{ $vendors->firstItem() }}–{{ $vendors->lastItem() }} of {{ $vendors->total() }}</span>
                {{ $vendors->links() }}
            </div>
        @endif
    </section>
@endsection
