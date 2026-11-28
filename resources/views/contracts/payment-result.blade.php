@extends('layouts.sepakat')

@section('title', 'Payment Result - '.$contract->contract_code)

@if($state === 'pending')
    @push('head')
        <meta http-equiv="refresh" content="5">
    @endpush
@endif

@section('content')
    <nav class="contract-breadcrumb" aria-label="Breadcrumb">
        <a class="back-link" href="{{ route('contracts.show', $contract) }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h12"/></svg>
            <span>Back to Contract</span>
        </a>
    </nav>

    <section class="welcome-row contract-form-heading">
        <div>
            <h1>{{ $state === 'success' ? 'Pembayaran Berhasil' : ($state === 'failed' ? 'Pembayaran Gagal' : 'Pembayaran Sedang Diproses') }}</h1>
            <p>{{ $contract->contract_code }} · {{ $contract->contract_name }}</p>
        </div>
    </section>

    <section class="contract-form-card" style="max-width:760px">
        @if($state === 'success')
            <div class="payment-success-note">
                Pembayaran telah dikonfirmasi berhasil. Dokumen kontrak sudah dapat diunduh.
            </div>
            <div class="payment-total-row">
                <span>Jumlah dibayar</span>
                <strong>Rp {{ number_format((float) ($payment?->amount ?? $contract->total_harga), 0, ',', '.') }}</strong>
            </div>
            <div class="contract-detail-actions" style="margin-top:20px">
                <a class="primary-button" href="{{ route('contracts.document.download', $contract) }}">Unduh PDF Kontrak</a>
                <a class="secondary-button" href="{{ route('contracts.document', $contract) }}">Lihat Pratinjau PDF</a>
                <a class="secondary-button" href="{{ route('contracts.show', $contract) }}">Kembali ke Kontrak</a>
            </div>
        @elseif($state === 'failed')
            <div class="payment-error" role="alert">
                Pembayaran tidak berhasil dikonfirmasi. Status: {{ str_replace('_', ' ', ucfirst($payment?->status ?: 'failed')) }}.
            </div>
            <p>Anda dapat mencoba pembayaran ulang. Pastikan saldo atau limit metode pembayaran mencukupi.</p>
            <div class="contract-detail-actions" style="margin-top:20px">
                <a class="primary-button" href="{{ route('contracts.payment', $contract) }}">Kembali ke Pembayaran</a>
                <a class="secondary-button" href="{{ route('contracts.show', $contract) }}">Kembali ke Kontrak</a>
            </div>
        @else
            <div class="payment-info-note">
                Midtrans belum mengirimkan konfirmasi final. Halaman ini diperbarui otomatis selama pembayaran masih diproses.
            </div>
            <div class="contract-detail-actions" style="margin-top:20px">
                <a class="primary-button" href="{{ route('contracts.payment.result', $contract) }}">Periksa Status Sekarang</a>
                <a class="secondary-button" href="{{ route('contracts.show', $contract) }}">Kembali ke Kontrak</a>
            </div>
        @endif
    </section>
@endsection
