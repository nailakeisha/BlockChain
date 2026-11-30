<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Dokumen Kontrak {{ $contract->contract_code }}</title>
    <style>
        @page { margin: 34px 42px 45px; }
        body { font-family: Inter, system-ui, sans-serif; font-size: 9px; color: {{ config('ui.colors.text') }}; line-height: 1.5; }
        .brand { width: 100%; border-collapse: collapse; border-bottom: 2px solid {{ config('ui.colors.primary') }}; padding-bottom: 12px; }
        .brand td { border: 0; padding: 0; vertical-align: middle; }
        .brand-name { color: {{ config('ui.colors.primary') }}; font-size: 15px; font-weight: bold; }
        .brand-name-row { display: flex; align-items: center; gap: 7px; }
        .pdf-brand-logo { width: 28px; height: 32px; display: block; }
        .brand-sub { color: {{ config('ui.colors.text_muted') }}; font-size: 7px; letter-spacing: 1px; }
        .code { text-align: right; }
        .code small, .muted { color: {{ config('ui.colors.text_muted') }}; }
        .code strong { display: block; color: {{ config('ui.colors.primary') }}; font-size: 9px; }
        .status { margin-top: 12px; color: {{ config('ui.colors.success') }}; font-size: 8px; }
        h1 { margin: 9px 0 3px; color: {{ config('ui.colors.primary') }}; font-size: 18px; text-align: center; }
        .subtitle { margin: 0 0 15px; color: {{ config('ui.colors.text_muted') }}; text-align: center; font-size: 9px; }
        .intro { padding: 10px 12px; background: {{ config('ui.colors.background') }}; border-left: 3px solid {{ config('ui.colors.info') }}; }
        .clause { margin-top: 15px; page-break-inside: avoid; }
        .clause-title { padding: 6px 8px; color: {{ config('ui.colors.surface') }}; background: {{ config('ui.colors.primary') }}; font-weight: bold; font-size: 8px; }
        .clause-body { padding: 9px; background: {{ config('ui.colors.background') }}; }
        .parties { width: 100%; border-collapse: separate; border-spacing: 7px 0; margin: 0 -7px; }
        .parties td { width: 50%; padding: 10px; border: 1px solid {{ config('ui.colors.border') }}; background: {{ config('ui.colors.background') }}; vertical-align: top; }
        .party-label { color: {{ config('ui.colors.primary') }}; font-size: 7px; font-weight: bold; letter-spacing: .5px; }
        .party-name { display: block; margin: 4px 0; color: {{ config('ui.colors.primary') }}; font-size: 10px; font-weight: bold; }
        .party-detail { color: {{ config('ui.colors.text_muted') }}; font-size: 8px; }
        table.items { width: 100%; border-collapse: collapse; }
        .items th { padding: 7px 6px; color: {{ config('ui.colors.surface') }}; background: {{ config('ui.colors.primary') }}; font-size: 7px; text-align: left; }
        .items td { padding: 7px 6px; border-bottom: 1px solid {{ config('ui.colors.border') }}; font-size: 8px; }
        .items tr:nth-child(even) td { background: {{ config('ui.colors.background') }}; }
        .num { text-align: right !important; white-space: nowrap; }
        .total { padding: 9px; color: {{ config('ui.colors.primary') }}; background: {{ config('ui.colors.info_soft') }}; text-align: right; font-size: 11px; font-weight: bold; }
        .note { margin-top: 7px; padding: 7px 9px; background: {{ config('ui.colors.info_soft') }}; color: {{ config('ui.colors.info') }}; font-size: 7px; }
        .facts { width: 100%; border-collapse: collapse; }
        .facts td { width: 50%; padding: 5px 7px; vertical-align: top; }
        .facts b { color: {{ config('ui.colors.primary') }}; }
        .terms { margin: 0; }
        .terms div { margin-bottom: 6px; }
        .party-confirmation { width: 100%; border-collapse: collapse; margin-top: 5px; }
        .party-confirmation td { width: 50%; padding: 8px; border: 1px solid {{ config('ui.colors.border') }}; background: {{ config('ui.colors.surface') }}; vertical-align: top; }
        .party-confirmation strong { display: block; margin: 5px 0; color: {{ config('ui.colors.primary') }}; }
        .hash { word-break: break-all; color: {{ config('ui.colors.primary') }}; font-family: Inter, system-ui, sans-serif; font-size: 7px; }
        .chain { color: {{ config('ui.colors.success') }}; font-weight: bold; }
        .footer { margin-top: 16px; padding-top: 8px; border-top: 1px solid {{ config('ui.colors.border') }}; color: {{ config('ui.colors.text_muted') }}; font-size: 7px; text-align: center; }
    </style>
</head>
<body>
    <table class="brand">
        <tr>
            <td><div class="brand-name-row"><img class="pdf-brand-logo" src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('logo-sepakat-32.png'))) }}" alt=""><span class="brand-name">SEPAKAT</span></div><div class="brand-sub">KONTRAK BISNIS DAN PENGADAAN</div></td>
            <td class="code"><small>REFERENSI</small><strong>{{ $contract->contract_code }}</strong><small>Versi {{ $contract->versi ?: 1 }}</small></td>
        </tr>
    </table>

    <div class="status">● STATUS KONTRAK: {{ mb_strtoupper(\App\Support\StatusPresenter::label($contract->display_status)) }} · STATUS PEMBAYARAN: {{ mb_strtoupper($paymentStatus) }}</div>
    <h1>{{ mb_strtoupper($contract->contract_name) }}</h1>
    <p class="subtitle">{{ $contract->contract_template ?: 'Perjanjian Kerja Sama Pengadaan' }} · Dibuat {{ $contract->created_at?->translatedFormat('d F Y') ?: '—' }}</p>
    <div class="intro">
        Para pihak di bawah ini menyepakati kerja sama berdasarkan rincian, nilai, jadwal, dan ketentuan dalam dokumen ini.
        @if ($contract->description)<br><strong>Ruang lingkup:</strong> {{ $contract->description }}@endif
    </div>

    <div class="clause">
        <div class="clause-title">PASAL 1 · IDENTITAS PARA PIHAK</div>
        <div class="clause-body">
            <table class="parties"><tr>
                <td><span class="party-label">PIHAK PERTAMA · KLIEN / PEMBELI</span>
                    <span class="party-name">{{ $client?->business_name ?: $client?->user_name ?: '—' }}</span>
                    <span class="party-detail">Nama akun: {{ $client?->user_name ?: '—' }}<br>Email: {{ $client?->user_email ?: '—' }}<br>Alamat: {{ $client?->business_address ?: 'Tidak tersedia' }}</span>
                </td>
                <td><span class="party-label">PIHAK KEDUA · VENDOR / PENYEDIA</span>
                    <span class="party-name">{{ $vendor?->business_name ?: $vendor?->user_name ?: '—' }}</span>
                    <span class="party-detail">Nama akun: {{ $vendor?->user_name ?: '—' }}<br>Email: {{ $vendor?->user_email ?: '—' }}<br>NIB: {{ $vendor?->nib ?: 'Tidak tersedia' }}<br>Alamat: {{ $vendor?->business_address ?: 'Tidak tersedia' }}</span>
                </td>
            </tr></table>
        </div>
    </div>

    <div class="clause">
        <div class="clause-title">PASAL 2 · RUANG LINGKUP &amp; MASA BERLAKU</div>
        <div class="clause-body">
            <table class="facts"><tr>
                <td><b>Tanggal mulai</b><br>{{ $contract->start_date?->translatedFormat('d F Y') ?: 'Belum ditentukan' }}</td>
                <td><b>Tanggal berakhir</b><br>{{ $contract->end_date?->translatedFormat('d F Y') ?: 'Belum ditentukan' }}</td>
            </tr><tr>
                <td><b>Status kontrak</b><br>{{ \App\Support\StatusPresenter::label($contract->display_status) }}</td>
                <td><b>Status pembayaran</b><br>{{ $paymentStatus }}</td>
            </tr><tr>
                <td><b>Kode kontrak</b><br>{{ $contract->contract_code }}</td>
                <td><b>Status persetujuan</b><br>{{ $vendorDecisionStatus === 'approved' ? 'Disetujui' : ($vendorDecisionStatus === 'rejected' ? 'Ditolak' : 'Menunggu Persetujuan') }} @if (in_array($vendorDecisionStatus, ['approved', 'rejected'], true)) · {{ $approvalAt ? $approvalAt->timezone('Asia/Jakarta')->translatedFormat('j F Y, H:i').' WIB' : 'Belum tersedia' }} @endif</td>
            </tr></table>
        </div>
    </div>

    <div class="clause">
        <div class="clause-title">PASAL 3 · RINCIAN BARANG &amp; NILAI TRANSAKSI</div>
        <div class="clause-body">
            <table class="items">
                <thead><tr><th>NO</th><th>NAMA BARANG / SPESIFIKASI</th><th>SATUAN</th><th class="num">JUMLAH</th><th class="num">HARGA SATUAN</th><th class="num">SUBTOTAL</th></tr></thead>
                <tbody>
                @forelse ($contract->items ?: [] as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td><td>{{ $item['name'] ?? '—' }}</td><td>{{ $item['unit'] ?? '—' }}</td>
                        <td class="num">{{ number_format((float) ($item['quantity'] ?? 0), 2, ',', '.') }}</td>
                        <td class="num">Rp {{ number_format((float) ($item['unit_price'] ?? 0), 0, ',', '.') }}</td>
                        <td class="num">Rp {{ number_format((float) ($item['subtotal'] ?? 0), 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Rincian produk tidak dicantumkan secara terpisah.</td></tr>
                @endforelse
                </tbody>
            </table>
            <div class="total">TOTAL NILAI PERJANJIAN: Rp {{ number_format((float) $contract->total_harga, 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="clause">
        <div class="clause-title">PASAL 4 · KETENTUAN LOGISTIK &amp; PENGIRIMAN</div>
        <div class="clause-body">
            <table class="facts"><tr>
                <td><b>Jadwal pengiriman</b><br>{{ $contract->jadwal_kirim?->translatedFormat('d F Y') ?: 'Belum ditentukan' }}<br>{{ $contract->delivery_time ?: 'Waktu belum ditentukan' }}</td>
                <td><b>Alamat tujuan</b><br>{{ $contract->delivery_address ?: 'Belum ditentukan' }}</td>
            </tr></table>
            <p><b>Instruksi khusus:</b> {{ $contract->delivery_notes ?: 'Tidak ada instruksi khusus.' }}</p>
        </div>
    </div>

    <div class="clause">
        <div class="clause-title">PASAL 5 · SYARAT PEMBAYARAN</div>
        <div class="clause-body">
            <table class="facts"><tr>
                <td><b>Skema pembayaran</b><br>{{ \App\Support\StatusPresenter::label($contract->payment_scheme ?: 'full_payment') }}</td>
                <td><b>Batas pembayaran</b><br>{{ $contract->payment_due_date?->translatedFormat('d F Y') ?: 'Belum ditentukan' }}</td>
            </tr></table>
            <p><b>Ketentuan:</b> {{ $contract->syarat_bayar ?: 'Tidak ada ketentuan tambahan yang dicantumkan.' }}</p>
            <p><b>Klausul penalti:</b> {{ $contract->penalty_clause ?: 'Tidak dicantumkan.' }}</p>
            @if ($payment)
                <div class="note"><strong>Pembayaran terkonfirmasi.</strong> Pesanan {{ $payment->order_id }} · {{ \App\Support\StatusPresenter::label($payment->provider) }} · {{ $payment->paid_at ? $payment->paid_at->timezone('Asia/Jakarta')->translatedFormat('j F Y, H:i').' WIB' : 'Belum tersedia' }} · Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</div>
            @endif
        </div>
    </div>

    <div class="clause">
        <div class="clause-title">PASAL 6 · KONFIRMASI PARA PIHAK</div>
        <div class="clause-body">
            <table class="party-confirmation"><tr>
                <td>
                    <span class="party-label">PIHAK PERTAMA · KLIEN</span>
                    <strong>{{ $client?->business_name ?: $client?->user_name ?: '—' }}</strong>
                    <span class="muted">Mengajukan kontrak: {{ $contract->created_at ? $contract->created_at->timezone('Asia/Jakarta')->translatedFormat('j F Y, H:i').' WIB' : 'Belum tersedia' }}</span>
                    @if ($payment)<br><span class="muted">Pembayaran dikonfirmasi: {{ $payment->paid_at ? $payment->paid_at->timezone('Asia/Jakarta')->translatedFormat('j F Y, H:i').' WIB' : 'Belum tersedia' }}</span>@endif
                </td>
                <td>
                    <span class="party-label">PIHAK KEDUA · VENDOR</span>
                    <strong>{{ $vendor?->business_name ?: $vendor?->user_name ?: '—' }}</strong>
                    @if ($vendorDecisionStatus === 'approved')
                        <span class="muted">Disetujui: {{ $approvalAt ? $approvalAt->timezone('Asia/Jakarta')->translatedFormat('j F Y, H:i').' WIB' : 'Belum tersedia' }}</span>
                    @elseif ($vendorDecisionStatus === 'rejected')
                        <span class="muted">Ditolak: {{ $approvalAt ? $approvalAt->timezone('Asia/Jakarta')->translatedFormat('j F Y, H:i').' WIB' : 'Belum tersedia' }}</span>
                    @else
                        <span class="muted">Menunggu Persetujuan</span>
                    @endif
                </td>
            </tr></table>
        </div>
    </div>

    <div class="clause">
        <div class="clause-title">PASAL 7 · INTEGRITAS KRIPTOGRAFIS &amp; JEJAK AUDIT SEPOLIA</div>
        <div class="clause-body">
            <p>Hash SHA-256 dari data kontrak:</p>
            <div class="hash">{{ $documentHash ?: 'Digest tersedia setelah pembayaran terverifikasi.' }}</div>
            <p><b>Status blockchain:</b>
                @if ($blockchainVerified)
                    <span class="chain">Tercatat {{ $blockchainRecord->waktu ? \Illuminate\Support\Carbon::parse($blockchainRecord->waktu)->timezone('Asia/Jakarta')->translatedFormat('j F Y, H:i').' WIB' : 'pada waktu yang tidak tersedia' }}.</span><br>
                    <b>Nomor blok:</b> {{ $blockchainRecord->block_number ?? 'Tidak tersedia' }}<br>
                    <b>Hash transaksi:</b> <span class="hash">{{ $blockchainRecord->tx_hash }}</span><br>
                    <a href="https://sepolia.etherscan.io/tx/{{ $blockchainRecord->tx_hash }}">Lihat transaksi di Etherscan</a><br>
                    <b>Pemeriksaan digest:</b> cocok dengan hash pada receipt transaksi dan data kontrak.
                @elseif ($blockchainRecord?->status === 'failed')
                    <span class="muted">Pencatatan ke blockchain gagal.</span>
                @elseif ($blockchainMismatch || $blockchainRecord?->status === 'mismatch')
                    <span class="muted">Tidak cocok: digest atau hash pada receipt tidak sama dengan digest tersimpan.</span>
                @elseif ($blockchainPending)
                    <span class="muted">Menunggu konfirmasi jaringan.</span><br>
                    <b>Hash transaksi:</b> <span class="hash">{{ $blockchainRecord->tx_hash }}</span><br>
                    <a href="https://sepolia.etherscan.io/tx/{{ $blockchainRecord->tx_hash }}">Periksa transaksi di Etherscan</a>
                @elseif ($blockchainRecord?->status === 'submitting')
                    <span class="muted">Transaksi belum dikirim.</span>
                @else
                    <span class="muted">Belum dikirim ke blockchain.</span>
                @endif
            </p>
        </div>
    </div>

    <div class="footer">Dokumen dibuat dari data kontrak tersimpan di SEPAKAT. Hash di atas adalah SHA-256 data kontrak; hash bukan tanda tangan digital.</div>
</body>
</html>
