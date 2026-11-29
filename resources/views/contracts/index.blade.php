@extends('layouts.sepakat')

@section('title', __('pages.contracts.title'))

@section('content')
    <section class="welcome-row">
        <div><h1>{{ __('pages.contracts.heading') }}</h1><p>{{ __('pages.contracts.description') }}</p></div>
        <x-button href="{{ route('contracts.create') }}" variant="primary">+ {{ __('pages.contracts.new') }}</x-button>
    </section>

    <section class="summary-grid contract-summary" aria-label="{{ __('pages.contracts.overview') }}">
        <article class="summary-card"><div class="summary-card-top"><span class="metric-icon icon-blue">▤</span></div><p>{{ __('pages.contracts.total') }}</p><strong class="metric-value" data-format-number="{{ $summary['total'] }}">{{ number_format($summary['total']) }}</strong></article>
        <article class="summary-card"><div class="summary-card-top"><span class="metric-icon icon-green">✓</span></div><p>{{ __('pages.contracts.active') }}</p><strong class="metric-value" data-format-number="{{ $summary['active'] }}">{{ number_format($summary['active']) }}</strong></article>
        <article class="summary-card"><div class="summary-card-top"><span class="metric-icon icon-orange">◷</span></div><p>{{ __('pages.contracts.needs_review') }}</p><strong class="metric-value" data-format-number="{{ $summary['pending'] }}">{{ number_format($summary['pending']) }}</strong></article>
        <article class="summary-card"><div class="summary-card-top"><span class="metric-icon icon-purple">◆</span></div><p>{{ __('pages.contracts.completed') }}</p><strong class="metric-value" data-format-number="{{ $summary['completed'] }}">{{ number_format($summary['completed']) }}</strong></article>
    </section>

    <section class="activity-card contracts-list-card">
        <div class="contracts-toolbar">
            <div><h2>{{ __('pages.contracts.all') }}</h2><p>{{ __('pages.contracts.agreement_count', ['count' => $contracts->total()]) }}</p></div>
            <form class="contract-filters" method="GET" action="{{ route('contracts.index') }}">
                <label class="filter-search"><span class="sr-only">{{ __('pages.contracts.search') }}</span><input type="search" name="q" value="{{ $search }}" placeholder="{{ __('pages.contracts.search_placeholder') }}"></label>
                <label class="filter-status"><span class="sr-only">{{ __('pages.contracts.filter_status') }}</span><select name="status"><option value="">{{ __('pages.contracts.all_statuses') }}</option>@foreach (\App\Models\Contract::STATUSES as $contractStatus)<option value="{{ $contractStatus }}" @selected($status === $contractStatus)>{{ \App\Support\StatusPresenter::label($contractStatus) }}</option>@endforeach</select></label>
                <x-button type="submit" variant="primary" size="sm">{{ __('pages.contracts.filter') }}</x-button>
                @if ($search !== '' || $status !== '')
                    <x-button href="{{ route('contracts.index') }}" variant="ghost" size="sm">{{ __('pages.contracts.clear') }}</x-button>
                @endif
            </form>
        </div>
        <div class="activity-table-wrap">
            <table class="activity-table contracts-table">
                <thead><tr><th>{{ __('pages.dashboard.contract') }}</th><th>{{ $counterpartyLabel }}</th><th>{{ __('pages.contracts.status') }}</th><th>{{ __('pages.contracts.value') }}</th><th>{{ __('pages.contracts.start_date') }}</th><th>{{ __('pages.contracts.end_date') }}</th><th>{{ __('pages.contracts.actions') }}</th></tr></thead>
                <tbody>
                    @forelse ($contracts as $contract)
                        @php($counterparty = auth()->user()->role === 'vendor' ? $contract->client : $contract->vendor)
                        <tr>
                            <td><a class="table-contract-link" href="{{ route('contracts.show', $contract) }}">{{ $contract->contract_name }}</a><small>{{ $contract->contract_code }}</small></td>
                            <td>{{ $counterparty?->business_name ?: $counterparty?->user_name }}</td>
                            <td><x-status-badge :status="$contract->status" /></td>
                            <td data-format-currency="{{ $contract->total_harga }}">Rp {{ number_format($contract->total_harga, 0, ',', '.') }}</td>
                            <td @if($contract->start_date) data-format-date="{{ $contract->start_date->format('Y-m-d') }}" @endif>{{ $contract->start_date?->translatedFormat('d F Y') ?? '—' }}</td>
                            <td @if($contract->end_date) data-format-date="{{ $contract->end_date->format('Y-m-d') }}" @endif>{{ $contract->end_date?->translatedFormat('d F Y') ?? '—' }}</td>
                            <td><x-button href="{{ route('contracts.show', $contract) }}" variant="ghost" size="sm">{{ __('pages.contracts.view') }}</x-button><x-button href="{{ route('contracts.edit', $contract) }}" variant="ghost" size="sm">{{ __('pages.contracts.edit') }}</x-button></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-empty-state
                                    :title="$search !== '' || $status !== '' ? __('pages.contracts.no_match') : __('pages.contracts.no_contracts')"
                                    :description="$search !== '' || $status !== '' ? __('pages.contracts.try_filter') : __('pages.contracts.get_started')"
                                />
                                @if ($search === '' && $status === '')
                                    <div class="ui-empty-state-action">
                                        <x-button href="{{ route('contracts.create') }}" variant="ghost">{{ __('pages.contracts.create') }}</x-button>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($contracts->hasPages())
            <div class="contracts-pagination">
                <span>{{ __('pages.contracts.showing', ['from' => $contracts->firstItem(), 'to' => $contracts->lastItem(), 'total' => $contracts->total()]) }}</span>
                {{ $contracts->links() }}
            </div>
        @endif
    </section>
@endsection
