@extends('layouts.sepakat')

@section('title', 'Payment - '.$contract->contract_code)
@if($payment && in_array($payment->status, ['pending'], true) && auth()->user()->role === 'client')
    @push('head')
        <meta http-equiv="refresh" content="10">
    @endpush
@endif

@section('content')
    @php($counterparty = auth()->user()->role === 'vendor' ? $contract->client : $contract->vendor)
    <nav class="contract-breadcrumb" aria-label="Breadcrumb">
        <a class="back-link" href="{{ auth()->user()->role === 'vendor' ? route('vendor.contracts.show', $contract) : route('contracts.show', $contract) }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h12"/></svg>
            <span>Back to Contract</span>
        </a>
        <span aria-hidden="true">/</span>
        <span>Payment</span>
    </nav>

    <section class="welcome-row contract-form-heading">
        <div><h1>Contract Payment</h1><p>{{ $contract->contract_code }} · {{ $contract->contract_name }}</p></div>
        <span class="status-badge status-{{ $contract->status }}">{{ str_replace('_', ' ', ucfirst($contract->status)) }}</span>
    </section>

    <div class="payment-page-grid">
        <section class="contract-form-card payment-panel">
            <div class="form-section-heading">
                <span class="form-section-dot dot-green"></span>
                <div><h2>Payment Summary</h2><p>Payment is processed securely by Midtrans.</p></div>
            </div>
            <dl class="payment-summary-details">
                <div><dt>Business partner</dt><dd>{{ $counterparty?->business_name ?: $counterparty?->user_name ?: '—' }}</dd></div>
                <div><dt>Contract status</dt><dd>{{ str_replace('_', ' ', ucfirst($contract->status)) }}</dd></div>
                <div><dt>Payment schedule</dt><dd>{{ str_replace('_', ' ', ucfirst($contract->payment_scheme ?: 'full_payment')) }}</dd></div>
                @if ($contract->payment_due_date)
                    <div><dt>Payment due date</dt><dd data-format-date="{{ $contract->payment_due_date->format('Y-m-d') }}">{{ $contract->payment_due_date->format('d F Y') }}</dd></div>
                @endif
            </dl>
            <div class="payment-total-row"><span>Amount due</span><strong data-format-currency="{{ (float) $contract->total_harga }}">Rp {{ number_format((float) $contract->total_harga, 0, ',', '.') }}</strong></div>

            @if ($payment)
                <div class="payment-existing-record">
                    <span>Latest payment</span>
                    <span class="status-badge payment-status-{{ $payment->status }}">{{ ucfirst($payment->status) }}</span>
                    <small><span>Order</span> {{ $payment->order_id }} @if($payment->paid_at)<span> · </span><span>Paid</span> <time data-format-date="{{ $payment->paid_at->toIso8601String() }}" data-format-date-kind="timestamp" data-format-date-time="true">{{ $payment->paid_at->format('d M Y H:i') }}</time>@endif</small>
                </div>
            @endif

            @if ($errors->has('payment'))
                <div class="payment-error" role="alert">{{ $errors->first('payment') }}</div>
            @endif

            @if ($canPay)
                @if ($midtransConfigured)
                    <form method="POST" action="{{ route('contracts.payment.checkout', $contract) }}">
                        @csrf
                        <button class="primary-button payment-submit" type="submit">Continue to secure payment</button>
                    </form>
                    <p class="payment-small-note">You will be redirected to Midtrans to select an available payment method.</p>
                @else
                    <div class="payment-error">Payment is not configured. Add your Midtrans server key to the local environment to enable checkout.</div>
                @endif
                @if($payment?->status === 'pending')
                    <a class="secondary-button" style="margin-top:10px" href="{{ route('contracts.payment', $contract) }}">Refresh payment status</a>
                    <a class="text-action" href="{{ route('contracts.show', $contract) }}" style="display:inline-block;margin-left:12px">Back to Contract</a>
                @endif
            @elseif (auth()->user()->role === 'vendor')
                <div class="payment-info-note">Only the client can start payment. You can check the transaction status here.</div>
            @elseif ($payment?->status === 'paid' || $contract->status === 'paid')
                <div class="payment-success-note">Payment is recorded as paid.</div>
                <a class="primary-button payment-submit" href="{{ route('contracts.payment.result', $contract) }}">Buka Hasil Pembayaran</a>
                <a class="secondary-button" style="margin-top:10px" href="{{ route('contracts.show', $contract) }}">Back to Contract</a>
            @else
                <div class="payment-info-note">
                    @if(auth()->user()->role === 'client')
                        Kontrak baru dibuat. Tunggu Vendor menyetujui kontrak sebelum pembayaran dapat dibuka.
                    @else
                        Pembayaran dapat dimulai oleh Client setelah kontrak disetujui.
                    @endif
                </div>
            @endif
        </section>

        <aside class="payment-side-card">
            <span class="payment-security-mark" aria-hidden="true">✓</span>
            <h2>Secure payment</h2>
            <p>Payment details are handled by Midtrans. SEPAKAT does not ask for card, bank, or wallet credentials on this page.</p>
            <a href="{{ route('contracts.document', $contract) }}">Review contract document →</a>
            <div style="margin-top:16px; word-break:break-all">
                <strong>SHA-256 kontrak</strong>
                <small>{{ $documentHash }}</small>
            </div>
            <div style="margin-top:12px">
                <strong>Sepolia</strong>
                @if($blockchainRecord && filled($blockchainRecord->tx_hash))
                    <small><a href="https://sepolia.etherscan.io/tx/{{ $blockchainRecord->tx_hash }}" target="_blank" rel="noopener">{{ $blockchainRecord->tx_hash }}</a></small>
                @else
                    <small>Belum ada transaction hash tervalidasi.</small>
                @endif
            </div>
        </aside>
    </div>
@endsection
