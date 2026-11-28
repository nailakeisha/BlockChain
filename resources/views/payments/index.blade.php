@extends('layouts.sepakat')

@section('title', 'Transaction History - SEPAKAT')

@section('content')
    <section class="welcome-row">
        <div><h1>Transaction History</h1><p>Payment records for contracts you participate in.</p></div>
    </section>

    <section class="activity-card payments-list-card">
        <div class="contracts-toolbar">
            <div><h2>Payments</h2><p>{{ $payments->total() }} transaction(s)</p></div>
        </div>
        <div class="activity-table-wrap">
            <table class="activity-table payments-table">
                <thead><tr><th>Contract</th><th>Order ID</th><th>Provider</th><th>Status</th><th>Amount (IDR)</th><th>Paid at</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td><a class="table-contract-link" href="{{ route('contracts.show', $payment->contract) }}">{{ $payment->contract->contract_name }}</a><small>{{ $payment->contract->contract_code }}</small></td>
                            <td>{{ $payment->order_id }}</td>
                            <td>{{ ucfirst($payment->provider) }}</td>
                            <td><span class="status-badge payment-status-{{ $payment->status }}">{{ ucfirst($payment->status) }}</span></td>
                            <td data-format-currency="{{ (float) $payment->amount }}">{{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                            <td @if($payment->paid_at) data-format-date="{{ $payment->paid_at->toIso8601String() }}" data-format-date-kind="timestamp" data-format-date-time="true" @endif>{{ $payment->paid_at?->format('d M Y H:i') ?? '—' }}</td>
                            <td><a class="table-action-link" href="{{ route('contracts.payment', $payment->contract) }}">Details</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty-state"><span class="empty-icon" aria-hidden="true">◷</span><strong>No transactions yet</strong><span>Payments will appear here after a client starts checkout.</span></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($payments->hasPages())
            <div class="contracts-pagination">
                <span>Showing {{ $payments->firstItem() }}–{{ $payments->lastItem() }} of {{ $payments->total() }}</span>
                {{ $payments->links() }}
            </div>
        @endif
    </section>
@endsection
