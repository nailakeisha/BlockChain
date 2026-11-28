@extends('layouts.sepakat')

@section('title', 'My Contracts - SEPAKAT')

@section('content')
    <section class="welcome-row">
        <div>
            <h1>My Contracts</h1>
            <p>Manage and track your business agreements.</p>
        </div>
        <a class="primary-button" href="{{ route('contracts.create') }}"><span aria-hidden="true">+</span> New Contract</a>
    </section>

    <section class="summary-grid contract-summary" aria-label="Contract overview">
        <article class="summary-card"><div class="summary-card-top"><span class="metric-icon icon-blue">▤</span></div><p>Total Contracts</p><strong class="metric-value" data-format-number="{{ $summary['total'] }}">{{ number_format($summary['total']) }}</strong></article>
        <article class="summary-card"><div class="summary-card-top"><span class="metric-icon icon-green">✓</span></div><p>Active</p><strong class="metric-value" data-format-number="{{ $summary['active'] }}">{{ number_format($summary['active']) }}</strong></article>
        <article class="summary-card"><div class="summary-card-top"><span class="metric-icon icon-orange">◷</span></div><p>Needs Review</p><strong class="metric-value" data-format-number="{{ $summary['pending'] }}">{{ number_format($summary['pending']) }}</strong></article>
        <article class="summary-card"><div class="summary-card-top"><span class="metric-icon icon-purple">◆</span></div><p>Completed</p><strong class="metric-value" data-format-number="{{ $summary['completed'] }}">{{ number_format($summary['completed']) }}</strong></article>
    </section>

    <section class="activity-card contracts-list-card">
        <div class="contracts-toolbar">
            <div><h2>All Contracts</h2><p>{{ $contracts->total() }} agreement(s)</p></div>
            <form class="contract-filters" method="GET" action="{{ route('contracts.index') }}">
                <label class="filter-search"><span class="sr-only">Search contracts</span><input type="search" name="q" value="{{ $search }}" placeholder="Search name, vendor, or code"></label>
                <label class="filter-status"><span class="sr-only">Filter by status</span><select name="status"><option value="">All statuses</option>@foreach (\App\Models\Contract::STATUSES as $contractStatus)<option value="{{ $contractStatus }}" @selected($status === $contractStatus)>{{ str_replace('_', ' ', ucfirst($contractStatus)) }}</option>@endforeach</select></label>
                <button class="filter-button" type="submit">Filter</button>
                @if ($search !== '' || $status !== '')
                    <a class="clear-filter" href="{{ route('contracts.index') }}">Clear</a>
                @endif
            </form>
        </div>
        <div class="activity-table-wrap">
            <table class="activity-table contracts-table">
                <thead><tr><th>Contract</th><th>{{ $counterpartyLabel }}</th><th>Status</th><th>Value (IDR)</th><th>Start Date</th><th>End Date</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse ($contracts as $contract)
                        @php($counterparty = auth()->user()->role === 'vendor' ? $contract->client : $contract->vendor)
                        <tr>
                            <td><a class="table-contract-link" href="{{ route('contracts.show', $contract) }}">{{ $contract->contract_name }}</a><small>{{ $contract->contract_code }}</small></td>
                            <td>{{ $counterparty?->business_name ?: $counterparty?->user_name }}</td>
                            <td><span class="status-badge status-{{ $contract->status }}">{{ str_replace('_', ' ', ucfirst($contract->status)) }}</span></td>
                            <td data-format-currency="{{ $contract->total_harga }}">{{ number_format($contract->total_harga, 0, ',', '.') }}</td>
                            <td @if($contract->start_date) data-format-date="{{ $contract->start_date->format('Y-m-d') }}" @endif>{{ $contract->start_date?->format('d M Y') ?? '—' }}</td>
                            <td @if($contract->end_date) data-format-date="{{ $contract->end_date->format('Y-m-d') }}" @endif>{{ $contract->end_date?->format('d M Y') ?? '—' }}</td>
                            <td><a class="table-action-link" href="{{ route('contracts.show', $contract) }}">View</a><a class="table-action-link" href="{{ route('contracts.edit', $contract) }}">Edit</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty-state"><span class="empty-icon" aria-hidden="true">▤</span><strong>{{ $search !== '' || $status !== '' ? 'No matching contracts' : 'No contracts yet' }}</strong><span>{{ $search !== '' || $status !== '' ? 'Try another search or filter.' : 'Create your first contract to get started.' }}</span>@if ($search === '' && $status === '')<a class="text-action" href="{{ route('contracts.create') }}">Create a contract</a>@endif</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($contracts->hasPages())
            <div class="contracts-pagination">
                <span>Showing {{ $contracts->firstItem() }}–{{ $contracts->lastItem() }} of {{ $contracts->total() }}</span>
                {{ $contracts->links() }}
            </div>
        @endif
    </section>
@endsection
