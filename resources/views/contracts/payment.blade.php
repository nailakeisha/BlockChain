@extends('layouts.sepakat')

@section('title', 'Pembayaran - '.$contract->contract_code)
@if ($payment && in_array($payment->status, ['pending'], true) && auth()->user()->role === 'client')
    @push('head')
        <meta http-equiv="refresh" content="10">
    @endpush
@endif

@section('content')
    @php($counterparty = auth()->user()->role === 'vendor' ? $contract->client : $contract->vendor)
    <nav class="contract-breadcrumb" aria-label="Breadcrumb">
        <a class="back-link" href="{{ auth()->user()->role === 'vendor' ? route('vendor.contracts.show', $contract) : route('contracts.show', $contract) }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h12"/></svg>
            <span>Kembali ke Kontrak</span>
        </a>
        <span aria-hidden="true">/</span>
        <span>Pembayaran</span>
    </nav>

    <section class="welcome-row contract-form-heading">
        <div><h1>Pembayaran Kontrak</h1><p>{{ $contract->contract_code }} · {{ $contract->contract_name }}</p></div>
        <x-status-badge :status="$contract->display_status" />
    </section>

    <div class="payment-page-grid">
        <section class="contract-form-card payment-panel">
            <div class="form-section-heading">
                <span class="form-section-dot dot-green"></span>
                <div><h2>Ringkasan Pembayaran</h2><p>Pembayaran diproses dengan aman oleh Midtrans.</p></div>
            </div>
            <dl class="payment-summary-details">
                <div><dt>Mitra bisnis</dt><dd>{{ $counterparty?->business_name ?: $counterparty?->user_name ?: '—' }}</dd></div>
                <div><dt>Status kontrak</dt><dd><x-status-badge :status="$contract->display_status" /></dd></div>
                <div><dt>Jadwal pembayaran</dt><dd><x-status-badge :status="$contract->payment_scheme ?: 'full_payment'" /></dd></div>
                @if ($contract->payment_due_date)
                    <div><dt>Batas pembayaran</dt><dd data-format-date="{{ $contract->payment_due_date->format('Y-m-d') }}">{{ $contract->payment_due_date->translatedFormat('d F Y') }}</dd></div>
                @endif
            </dl>
            <div class="payment-total-row"><span>Jumlah yang harus dibayar</span><strong data-format-currency="{{ (float) $contract->total_harga }}">Rp {{ number_format((float) $contract->total_harga, 0, ',', '.') }}</strong></div>

            @if ($payment)
                <div class="payment-existing-record">
                    <span>Pembayaran terakhir</span>
                    <x-status-badge :status="$payment->status" />
                    <small><span>Pesanan</span> {{ $payment->order_id }} @if ($payment->paid_at)<span> · </span><span>Dibayar</span> <time data-format-date="{{ $payment->paid_at->toIso8601String() }}" data-format-date-kind="timestamp" data-format-date-time="true">{{ $payment->paid_at->timezone('Asia/Jakarta')->translatedFormat('j F Y, H:i') }} WIB</time>@endif</small>
                </div>
            @endif

            @if ($errors->has('payment'))
                <x-alert type="danger" role="alert">{{ $errors->first('payment') }}</x-alert>
            @endif

            @if ($canPay)
                @if ($midtransConfigured)
                    <form method="POST" action="{{ route('contracts.payment.checkout', $contract) }}">
                        @csrf
                        <x-button type="submit" variant="primary" class="payment-submit">Lanjutkan ke pembayaran</x-button>
                    </form>
                    <p class="payment-small-note">Anda akan diarahkan ke Midtrans untuk memilih metode pembayaran yang tersedia.</p>
                @else
                    <x-alert type="danger" role="alert">Pembayaran belum dikonfigurasi. Tambahkan kunci server Midtrans pada lingkungan aplikasi untuk mengaktifkan pembayaran.</x-alert>
                @endif
                @if ($payment?->status === 'pending')
                    <x-button href="{{ route('contracts.payment', $contract) }}" variant="secondary" class="payment-refresh">Perbarui status pembayaran</x-button>
                    <x-button href="{{ route('contracts.show', $contract) }}" variant="ghost">Kembali ke Kontrak</x-button>
                @endif
            @elseif (auth()->user()->role === 'vendor')
                <x-alert type="info">Hanya Klien yang dapat memulai pembayaran. Anda dapat memeriksa status transaksi di sini.</x-alert>
            @elseif ($payment?->status === 'paid')
                <x-alert type="success">Pembayaran tercatat sebagai lunas.</x-alert>
                <x-button href="{{ route('contracts.payment.result', $contract) }}" variant="primary" class="payment-submit">Buka hasil pembayaran</x-button>
                <x-button href="{{ route('contracts.show', $contract) }}" variant="secondary" class="payment-refresh">Kembali ke Kontrak</x-button>
            @else
                <x-alert type="info">
                    @if (auth()->user()->role === 'client')
                        Kontrak baru dibuat. Tunggu Vendor menyetujui kontrak sebelum pembayaran dapat dibuka.
                    @else
                        Klien dapat memulai pembayaran setelah kontrak disetujui.
                    @endif
                </x-alert>
            @endif
        </section>

        <aside class="payment-side-card">
            <span class="payment-security-mark" aria-hidden="true">✓</span>
            <h2>Pembayaran aman</h2>
            <p>Detail pembayaran ditangani Midtrans. SEPAKAT tidak meminta data kartu, rekening, atau dompet digital pada halaman ini.</p>
            <a href="{{ route('contracts.document', $contract) }}">Lihat dokumen kontrak →</a>
            @if (auth()->user()->role === 'client')
                <div class="payment-hash">
                    <strong>Hash SHA-256 kontrak</strong>
                    <small>{{ $documentHash ?: 'Digest tersedia setelah pembayaran terverifikasi.' }}</small>
                </div>
                <div class="payment-blockchain">
                    <strong>Sepolia</strong>
                    @if ($blockchainRecord && is_string($blockchainRecord->tx_hash) && preg_match('/^0x[a-fA-F0-9]{64}$/', $blockchainRecord->tx_hash) === 1)
                        <small>Status: {{ \App\Support\StatusPresenter::label($blockchainRecord->status) }}</small>
                        <small><a href="https://sepolia.etherscan.io/tx/{{ $blockchainRecord->tx_hash }}" target="_blank" rel="noopener noreferrer">{{ $blockchainRecord->tx_hash }}</a></small>
                    @elseif ($blockchainRecord && $blockchainRecord->status === 'failed')
                        <small>Hash belum berhasil dicatat ke Sepolia. Pembayaran tetap tersimpan; periksa konfigurasi dan log aplikasi.</small>
                    @elseif ($blockchainRecord && $blockchainRecord->status === 'submitting')
                        <small>Transaksi Sepolia sedang dikirim.</small>
                    @else
                        <small>Belum ada hash transaksi yang tervalidasi.</small>
                    @endif
                </div>
            @endif
        </aside>
    </div>
@endsection
