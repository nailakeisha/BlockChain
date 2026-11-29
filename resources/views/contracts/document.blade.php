@extends('layouts.sepakat')

@section('title', 'Dokumen Kontrak - '.$contract->contract_code)

@section('content')
    <nav class="contract-breadcrumb no-print" aria-label="Breadcrumb">
        <a class="back-link" href="{{ auth()->user()->role === 'vendor' ? route('vendor.contracts.show', $contract) : route('contracts.show', $contract) }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h12"/></svg>
            <span>Kembali ke Kontrak</span>
        </a>
        <span aria-hidden="true">/</span>
        <span>Dokumen Kontrak</span>
        @if (in_array($contract->status, ['paid', 'completed'], true))
            <x-button href="{{ route('contracts.payment.result', $contract) }}" variant="ghost" size="sm">Status Pembayaran</x-button>
        @endif
    </nav>

    <section class="welcome-row document-toolbar no-print">
        <div>
            <h1>Dokumen Kontrak</h1>
            <p>Pratinjau kontrak, nilai transaksi, ketentuan, dan bukti integritas data.</p>
        </div>
        @if (in_array($contract->status, ['paid', 'completed'], true))
            <x-button href="{{ route('contracts.document.download', $contract) }}" variant="primary">Unduh PDF</x-button>
        @else
            <x-button type="button" variant="primary" onclick="window.print()">Cetak / Simpan PDF</x-button>
        @endif
    </section>

    @if ($preview)
        <x-alert type="warning" class="document-preview-notice no-print">Pratinjau — kontrak ini belum berstatus selesai dan belum dapat diunduh sebagai PDF final.</x-alert>
    @endif

    <article class="contract-document">
        <header class="document-header">
            <div class="document-brand"><span class="document-brand-mark">S</span><span>SEPAKAT<small>PERJANJIAN PENGADAAN</small></span></div>
            <div class="document-code"><small>NOMOR KONTRAK</small><strong>{{ $contract->contract_code }}</strong><small>Versi {{ $contract->versi ?: 1 }}</small></div>
        </header>

        <div class="document-status-line">
            <x-status-badge :status="$contract->status" />
            <span>Dibuat {{ $contract->created_at?->translatedFormat('d F Y') ?: '—' }}@if ($payment) · Pembayaran terkonfirmasi @endif</span>
        </div>

        <h1 class="document-title">{{ $contract->contract_name }}</h1>
        <p class="document-template">{{ $contract->contract_template ?: 'Perjanjian Kerja Sama Pengadaan' }}</p>
        <p class="document-introduction">
            Para pihak menyepakati kerja sama pengadaan berdasarkan rincian, nilai, jadwal, dan ketentuan dalam dokumen ini.
            @if ($contract->description)<br><strong>Ruang lingkup:</strong> <span class="document-preserve">{{ $contract->description }}</span>@endif
        </p>

        <section class="document-section">
            <h2><span>01</span> Identitas Para Pihak</h2>
            <div class="document-parties">
                <div><small>PIHAK PERTAMA · KLIEN / PEMBELI</small><strong>{{ $client?->business_name ?: $client?->user_name ?: '—' }}</strong><span>Nama akun: {{ $client?->user_name ?: '—' }}</span><span>Email: {{ $client?->user_email ?: '—' }}</span><span>NIB: {{ $client?->nib ?: 'Tidak tersedia' }}</span><span>Alamat: {{ $client?->business_address ?: 'Tidak tersedia' }}</span></div>
                <div><small>PIHAK KEDUA · VENDOR / PENYEDIA</small><strong>{{ $vendor?->business_name ?: $vendor?->user_name ?: '—' }}</strong><span>Nama akun: {{ $vendor?->user_name ?: '—' }}</span><span>Email: {{ $vendor?->user_email ?: '—' }}</span><span>NIB: {{ $vendor?->nib ?: 'Tidak tersedia' }}</span><span>Alamat: {{ $vendor?->business_address ?: 'Tidak tersedia' }}</span></div>
            </div>
        </section>

        <section class="document-section">
            <h2><span>02</span> Ruang Lingkup &amp; Masa Berlaku</h2>
            <div class="document-facts">
                <div><small>TANGGAL MULAI</small><strong>{{ $contract->start_date?->translatedFormat('d F Y') ?: 'Belum ditentukan' }}</strong></div>
                <div><small>TANGGAL BERAKHIR</small><strong>{{ $contract->end_date?->translatedFormat('d F Y') ?: 'Belum ditentukan' }}</strong></div>
                <div><small>STATUS KONTRAK</small><strong>{{ \App\Support\StatusPresenter::label($contract->status) }}</strong></div>
                <div><small>PERSETUJUAN VENDOR</small><strong>{{ $contract->waktu_acc?->translatedFormat('d F Y H:i') ?: 'Belum tercatat' }}</strong></div>
            </div>
        </section>

        <section class="document-section">
            <h2><span>03</span> Rincian Barang &amp; Nilai Transaksi</h2>
            <div class="document-table-wrap">
                <table class="document-table">
                    <thead><tr><th>No.</th><th>Nama Barang / Spesifikasi</th><th>Satuan</th><th>Jumlah</th><th>Harga Satuan</th><th>Subtotal</th></tr></thead>
                    <tbody>
                        @forelse ($contract->items ?? [] as $item)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $item['name'] ?? '—' }}</td>
                                <td>{{ $item['unit'] ?? '—' }}</td>
                                <td>{{ number_format((float) ($item['quantity'] ?? 0), 2, ',', '.') }}</td>
                                <td>Rp {{ number_format((float) ($item['unit_price'] ?? 0), 0, ',', '.') }}</td>
                                <td>Rp {{ number_format((float) ($item['subtotal'] ?? 0), 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6">Rincian produk tidak dicantumkan secara terpisah.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="document-total"><span>Total Nilai Perjanjian</span><strong>Rp {{ number_format((float) $contract->total_harga, 0, ',', '.') }}</strong></div>
        </section>

        <section class="document-section">
            <h2><span>04</span> Ketentuan Logistik &amp; Pengiriman</h2>
            <dl class="document-terms">
                <div><dt>Jadwal pengiriman</dt><dd>{{ $contract->jadwal_kirim?->translatedFormat('d F Y') ?: 'Belum ditentukan' }} · {{ $contract->delivery_time ?: 'Waktu belum ditentukan' }}</dd></div>
                <div><dt>Alamat pengiriman</dt><dd class="document-preserve">{{ $contract->delivery_address ?: 'Belum ditentukan' }}</dd></div>
                <div><dt>Instruksi khusus</dt><dd class="document-preserve">{{ $contract->delivery_notes ?: 'Tidak ada instruksi khusus.' }}</dd></div>
            </dl>
        </section>

        <section class="document-section">
            <h2><span>05</span> Syarat Pembayaran</h2>
            <dl class="document-terms">
                <div><dt>Skema pembayaran</dt><dd>{{ \App\Support\StatusPresenter::label($contract->payment_scheme ?: 'full_payment') }}</dd></div>
                <div><dt>Batas pembayaran</dt><dd>{{ $contract->payment_due_date?->translatedFormat('d F Y') ?: 'Belum ditentukan' }}</dd></div>
                <div><dt>Ketentuan pembayaran</dt><dd class="document-preserve">{{ $contract->syarat_bayar ?: 'Tidak ada ketentuan tambahan yang dicantumkan.' }}</dd></div>
                <div><dt>Klausul penalti</dt><dd class="document-preserve">{{ $contract->penalty_clause ?: 'Tidak dicantumkan.' }}</dd></div>
            </dl>
            @if ($payment)
                <div class="document-payment-proof"><strong>Pembayaran terkonfirmasi</strong><span>Pesanan {{ $payment->order_id }} · {{ \App\Support\StatusPresenter::label($payment->provider) }} · {{ $payment->paid_at?->translatedFormat('d F Y H:i') ?: 'Waktu tidak tersedia' }}</span><strong>Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</strong></div>
            @endif
        </section>

        <section class="document-section">
            <h2><span>06</span> Konfirmasi Para Pihak</h2>
            <div class="document-signatures">
                <div><span>PIHAK PERTAMA · KLIEN</span><strong>{{ $client?->business_name ?: $client?->user_name ?: '—' }}</strong><small>Tanda tangan elektronik belum tersedia pada aplikasi.</small></div>
                <div><span>PIHAK KEDUA · VENDOR</span><strong>{{ $vendor?->business_name ?: $vendor?->user_name ?: '—' }}</strong><small>Status persetujuan: {{ \App\Support\StatusPresenter::label($contract->status) }}. Tanda tangan elektronik belum tersedia.</small></div>
            </div>
        </section>

        <section class="document-section document-audit">
            <h2><span>07</span> Integritas Kriptografis &amp; Jejak Audit Sepolia</h2>
            <div class="document-hash-label">Hash SHA-256 dari data kontrak</div>
            <code class="document-hash">{{ $documentHash }}</code>
            <div class="document-blockchain-status">
                @if ($blockchainVerified)
                    <strong class="is-verified">Hash cocok dengan record transaksi tersimpan.</strong>
                    <span>Status record: {{ \App\Support\StatusPresenter::label($blockchainRecord->status ?: 'unknown') }}</span>
                    <a href="https://sepolia.etherscan.io/tx/{{ $blockchainRecord->tx_hash }}" target="_blank" rel="noopener noreferrer">Lihat transaksi Sepolia · {{ $blockchainRecord->tx_hash }}</a>
                @elseif ($blockchainTransactionMatches)
                    <strong>Transaksi sudah dikirim ke Sepolia; menunggu konfirmasi jaringan atau verifikasi digest.</strong>
                    <span>Status record: {{ \App\Support\StatusPresenter::label($blockchainRecord->status) }}</span>
                    <a href="https://sepolia.etherscan.io/tx/{{ $blockchainRecord->tx_hash }}" target="_blank" rel="noopener noreferrer">Periksa transaksi Sepolia · {{ $blockchainRecord->tx_hash }}</a>
                @elseif ($blockchainRecord?->status === 'failed')
                    <strong>Pencatatan hash ke Sepolia gagal. Silakan coba lagi setelah konfigurasi server diperiksa.</strong>
                @else
                    <strong>Belum ada transaksi Sepolia tervalidasi yang cocok dengan digest dokumen ini.</strong>
                @endif
            </div>
        </section>

        <p class="document-disclaimer">Dokumen dibuat dari data kontrak yang tersimpan di SEPAKAT. Digest SHA-256 mengidentifikasi data kontrak, bukan file PDF dan bukan tanda tangan digital.</p>
    </article>
@endsection
