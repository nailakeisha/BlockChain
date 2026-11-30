@extends('layouts.sepakat')

@section('title', __('pages.dashboard.title'))

@section('content')
    <section class="welcome-row">
        <div>
            @auth
                <h1>{{ __('pages.dashboard.welcome_back', ['name' => auth()->user()->user_name]) }}</h1>
            @else
                <h1>{{ __('pages.dashboard.welcome') }}</h1>
            @endauth
            <p>{{ __('pages.dashboard.overview') }}</p>
        </div>
        <span class="dashboard-date" data-format-month-year="{{ now()->toIso8601String() }}">{{ now()->translatedFormat('F Y') }}</span>
    </section>

    @guest
        <div class="preview-notice" role="status">{{ __('pages.dashboard.preview') }}</div>
    @endguest

    <section class="summary-grid" aria-label="{{ __('pages.dashboard.summary') }}">
        <article class="summary-card">
            <div class="summary-card-top"><span class="metric-icon icon-blue"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l4 4v14H6zM14 3v5h5M9 12h7m-7 4h5"/></svg></span></div>
            <p>{{ __('pages.dashboard.active') }}</p><strong class="metric-value" data-format-number="{{ $activeContracts }}">{{ number_format($activeContracts) }}</strong><small>{{ __('pages.dashboard.in_progress') }}</small>
        </article>
        <article class="summary-card">
            <div class="summary-card-top"><span class="metric-icon icon-orange"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span></div>
            <p>{{ __('pages.dashboard.needs_review') }}</p><strong class="metric-value" data-format-number="{{ $needsReview }}">{{ number_format($needsReview) }}</strong><small>{{ __('pages.dashboard.draft_review') }}</small>
        </article>
        <article class="summary-card">
            <div class="summary-card-top"><span class="metric-icon icon-purple"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.2 11h10.9l2-8H6M9 19h.01M17 19h.01"/></svg></span></div>
            <p>{{ __('pages.dashboard.contract_value') }}</p><strong class="metric-value metric-currency" data-format-currency="{{ $yearToDateValue }}">Rp {{ number_format($yearToDateValue, 0, ',', '.') }}</strong><small>{{ __('pages.dashboard.created_this_year') }}</small>
        </article>
        <article class="summary-card">
            <div class="summary-card-top"><span class="metric-icon icon-green"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg></span></div>
            <p>{{ __('pages.dashboard.completed') }}</p><strong class="metric-value" data-format-number="{{ $completedContracts }}">{{ number_format($completedContracts) }}</strong><small>{{ __('pages.dashboard.successfully_completed') }}</small>
        </article>
    </section>

    <div class="dashboard-columns">
        <section class="activity-card">
            <div class="card-heading">
                <h2>{{ __('pages.dashboard.recent_activity') }}</h2>
                <x-button href="{{ route('contracts.index') }}" variant="ghost" size="sm">{{ __('pages.dashboard.view_all') }}</x-button>
            </div>
            <div class="activity-table-wrap">
                <table class="activity-table">
                    <thead><tr><th>{{ __('pages.dashboard.contract') }}</th><th>{{ $counterpartyLabel }}</th><th>{{ __('pages.dashboard.status') }}</th><th>{{ __('pages.dashboard.value') }}</th><th>{{ __('pages.dashboard.start_date') }}</th></tr></thead>
                    <tbody>
                        @forelse ($recentContracts as $contract)
                            @php($counterparty = auth()->user()->role === 'vendor' ? $contract->client : $contract->vendor)
                            <tr>
                                <td><a class="table-contract-link" href="{{ route('contracts.show', $contract) }}">{{ $contract->contract_name }}</a><small>{{ $contract->contract_code }}</small></td>
                                <td>{{ $counterparty?->business_name ?: $counterparty?->user_name }}</td>
                                <td><x-status-badge :status="$contract->display_status" /></td>
                                <td data-format-currency="{{ $contract->total_harga }}">Rp {{ number_format($contract->total_harga, 0, ',', '.') }}</td>
                                <td @if($contract->start_date) data-format-date="{{ $contract->start_date->format('Y-m-d') }}" @endif>{{ $contract->start_date?->translatedFormat('d F Y') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><x-empty-state :title="__('pages.dashboard.empty')" :description="__('pages.dashboard.empty_description')">
                                <x-slot:action><x-button href="{{ route('contracts.create') }}" variant="ghost">{{ __('pages.dashboard.create_contract') }}</x-button></x-slot:action>
                            </x-empty-state></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <aside class="dashboard-side-panels">
            <section class="notice-card">
                <div class="notice-heading"><span class="notice-icon" aria-hidden="true">!</span><h2>{{ __('pages.dashboard.action_required') }}</h2></div>
                <p>{{ $needsReview > 0 ? __('pages.dashboard.needs_review_count', ['count' => $needsReview]) : __('pages.dashboard.none_to_review') }}</p>
                @if ($needsReview > 0)
                    <x-button href="{{ route('contracts.index', ['status' => 'draft']) }}" variant="primary" size="sm">{{ __('pages.dashboard.review_contracts') }}</x-button>
                @else
                    <span class="notice-button" aria-disabled="true">{{ __('pages.dashboard.all_caught_up') }}</span>
                @endif
            </section>

            <section class="side-card spending-card">
                <div class="side-card-heading"><h2>{{ __('pages.dashboard.monthly_value') }}</h2><span>{{ now()->format('Y') }}</span></div>
                <div class="chart-placeholder" role="img" aria-label="{{ __('pages.dashboard.chart_label') }}">
                    <div class="chart-bars">
                        @foreach ($monthlyValues as $month)
                            @php($barHeight = $maxMonthlyValue > 0 ? max(4, round(($month['value'] / $maxMonthlyValue) * 100)) : 4)
                            <div class="chart-bar-column" title="{{ $month['label'] }}: Rp {{ number_format($month['value'], 0, ',', '.') }}" data-format-currency-title="{{ $month['value'] }}" data-month-label="{{ $month['label'] }}">
                                <svg class="chart-bar" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true"><rect x="0" y="{{ 100 - $barHeight }}" width="100" height="{{ $barHeight }}" rx="5" /></svg>
                                <span class="chart-bar-label">{{ $month['short'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            <section class="side-card vendors-card">
                <div class="side-card-heading"><h2>{{ __('pages.dashboard.frequent_counterparties', ['label' => $counterpartyLabel]) }}</h2></div>
                @forelse ($frequentVendors as $counterparty)
                    <div class="vendor-row">
                        <span class="vendor-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($counterparty->counterparty_name, 0, 1)) }}</span>
                        <span class="vendor-copy">
                            <strong>{{ $counterparty->counterparty_name }}</strong>
                            <small>{{ __('pages.dashboard.contract_count', ['count' => $counterparty->contract_count]) }}</small>
                        </span>
                    </div>
                @empty
                    <div class="vendor-empty">{{ __('pages.dashboard.counterparty_empty') }}</div>
                @endforelse
                <x-button href="{{ route('contracts.index') }}" variant="ghost" size="sm">{{ __('pages.dashboard.browse_contracts') }}</x-button>
            </section>
        </aside>
    </div>
@endsection
