@extends('layouts.sepakat')

@section('title', 'Hasil Pembayaran - '.$contract->contract_code)

@if ($state === 'pending')
    @push('head')
        <meta http-equiv="refresh" content="5">
    @endpush
@endif
@if ($state === 'success')
    @push('scripts')
        <script>
            const downloadLink = document.createElement('a');
            downloadLink.href = @json(route('contracts.document.download', $contract));
            downloadLink.download = '';
            document.body.appendChild(downloadLink);
            downloadLink.click();
            downloadLink.remove();
        </script>
    @endpush
@elseif ($state === 'failed')
    @push('scripts')
        <script>
            window.alert(@json('Pembayaran gagal. Silakan coba lagi atau pilih metode pembayaran lain.'));
        </script>
    @endpush
@endif

@section('content')
    <nav class="contract-breadcrumb no-print" aria-label="Breadcrumb">
        <a class="back-link" href="{{ route('contracts.show', $contract) }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h12"/></svg>
            <span>Kembali ke Kontrak</span>
        </a>
    </nav>

    <section class="welcome-row contract-form-heading">
        <div>
            <h1>{{ $state === 'success' ? 'Pembayaran Berhasil' : ($state === 'failed' ? 'Pembayaran Gagal' : 'Pembayaran Sedang Diproses') }}</h1>
            <p>{{ $contract->contract_code }} · {{ $contract->contract_name }}</p>
        </div>
    </section>

    <section class="contract-form-card payment-result-card">
        @if ($state === 'success')
            <div class="payment-success-note">
                Pembayaran telah dikonfirmasi berhasil. Unduhan PDF kontrak akan dimulai.
            </div>
            <div class="payment-info-note">
                <strong>Hash dokumen SHA-256:</strong><br>
                <code>0x{{ $documentHash }}</code>
            </div>
            @if (filled($blockchainRecord?->tx_hash))
                <div class="payment-success-note">
                    Hash transaksi Sepolia:
                    <a href="https://sepolia.etherscan.io/tx/{{ $blockchainRecord->tx_hash }}" target="_blank" rel="noopener noreferrer">
                        {{ $blockchainRecord->tx_hash }}
                    </a>
                    <span>Status: {{ \App\Support\StatusPresenter::label($blockchainRecord->status) }}</span>
                </div>
            @elseif ($blockchainRecord?->status === 'failed')
                <div class="payment-error" role="alert">
                    Hash dokumen belum berhasil dicatat ke Sepolia. Silakan periksa konfigurasi server.
                </div>
            @elseif (! $blockchainTableReady)
                <div class="payment-info-note">
                    Database Sepolia belum siap. Jalankan migrasi database agar transaksi dan hash dapat disimpan.
                </div>
            @else
                <div class="payment-info-note">
                    Hash dokumen belum memiliki transaksi Sepolia. Status akan diperbarui saat pencatatan berhasil.
                </div>
            @endif
            <div class="payment-total-row">
                <span>Jumlah dibayar</span>
                <strong>Rp {{ number_format((float) ($payment?->amount ?? $contract->total_harga), 0, ',', '.') }}</strong>
            </div>
            <div class="contract-detail-actions">
                <x-button href="{{ route('contracts.document.download', $contract) }}" variant="primary">Unduh PDF Kontrak</x-button>
                <x-button href="{{ route('contracts.document', $contract) }}" variant="secondary">Lihat Pratinjau PDF</x-button>
                <x-button href="{{ route('contracts.show', $contract) }}" variant="secondary">Kembali ke Kontrak</x-button>
            </div>
        @elseif ($state === 'failed')
            <div class="payment-error" role="alert">
                Pembayaran tidak berhasil dikonfirmasi. Status: {{ \App\Support\StatusPresenter::label($payment?->status ?: 'failed') }}.
            </div>
            <p>Anda dapat mencoba pembayaran ulang. Pastikan saldo atau limit metode pembayaran mencukupi.</p>
            <div class="contract-detail-actions">
                <x-button href="{{ route('contracts.payment', $contract) }}" variant="primary">Kembali ke Pembayaran</x-button>
                <x-button href="{{ route('contracts.show', $contract) }}" variant="secondary">Kembali ke Kontrak</x-button>
            </div>
        @else
            <div class="payment-info-note">
                Midtrans belum mengirimkan konfirmasi final. Halaman ini diperbarui otomatis selama pembayaran masih diproses.
            </div>
            <div class="contract-detail-actions">
                <x-button href="{{ route('contracts.payment.result', $contract) }}" variant="primary">Periksa Status Sekarang</x-button>
                <x-button href="{{ route('contracts.show', $contract) }}" variant="secondary">Kembali ke Kontrak</x-button>
            </div>
        @endif
    </section>
@endsection
