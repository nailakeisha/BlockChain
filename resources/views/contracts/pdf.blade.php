<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Dokumen Kontrak {{ $contract->contract_code }}</title>
    <style>
        @page { margin: 34px 42px 45px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #233550; line-height: 1.5; }
        .brand { width: 100%; border-collapse: collapse; border-bottom: 2px solid #16345f; padding-bottom: 12px; }
        .brand td { border: 0; padding: 0; vertical-align: middle; }
        .brand-name { color: #15345f; font-size: 15px; font-weight: bold; }
        .brand-sub { color: #7e8da4; font-size: 7px; letter-spacing: 1px; }
        .code { text-align: right; }
        .code small, .muted { color: #78879b; }
        .code strong { display: block; color: #18365f; font-size: 9px; }
        .status { margin-top: 12px; color: #14835d; font-size: 8px; }
        h1 { margin: 9px 0 3px; color: #15345f; font-size: 18px; text-align: center; }
        .subtitle { margin: 0 0 15px; color: #6d7c92; text-align: center; font-size: 9px; }
        .intro { padding: 10px 12px; background: #f4f7fc; border-left: 3px solid #2862e8; }
        .clause { margin-top: 15px; page-break-inside: avoid; }
        .clause-title { padding: 6px 8px; color: #fff; background: #17345e; font-weight: bold; font-size: 8px; }
        .clause-body { padding: 9px; background: #f3f6fc; }
        .parties { width: 100%; border-collapse: separate; border-spacing: 7px 0; margin: 0 -7px; }
        .parties td { width: 50%; padding: 10px; border: 1px solid #e3eaf5; background: #f3f6fc; vertical-align: top; }
        .party-label { color: #245cce; font-size: 7px; font-weight: bold; letter-spacing: .5px; }
        .party-name { display: block; margin: 4px 0; color: #18365f; font-size: 10px; font-weight: bold; }
        .party-detail { color: #52647e; font-size: 8px; }
        table.items { width: 100%; border-collapse: collapse; }
        .items th { padding: 7px 6px; color: #fff; background: #17345e; font-size: 7px; text-align: left; }
        .items td { padding: 7px 6px; border-bottom: 1px solid #e5ebf3; font-size: 8px; }
        .items tr:nth-child(even) td { background: #f5f8fd; }
        .num { text-align: right !important; white-space: nowrap; }
        .total { padding: 9px; color: #17345e; background: #e8efff; text-align: right; font-size: 11px; font-weight: bold; }
        .note { margin-top: 7px; padding: 7px 9px; background: #edf4ff; color: #3c587f; font-size: 7px; }
        .facts { width: 100%; border-collapse: collapse; }
        .facts td { width: 50%; padding: 5px 7px; vertical-align: top; }
        .facts b { color: #203b62; }
        .terms { margin: 0; }
        .terms div { margin-bottom: 6px; }
        .signatures { width: 100%; border-collapse: collapse; margin-top: 5px; }
        .signatures td { width: 50%; padding: 8px; border: 1px solid #e3eaf5; background: #fff; vertical-align: top; }
        .signatures strong { display: block; margin: 5px 0; color: #17345e; }
        .hash { word-break: break-all; color: #15345f; font-family: DejaVu Sans Mono, monospace; font-size: 7px; }
        .chain { color: #167451; font-weight: bold; }
        .footer { margin-top: 16px; padding-top: 8px; border-top: 1px solid #dfe6f0; color: #718198; font-size: 7px; text-align: center; }
    </style>
</head>
<body>
    <table class="brand">
        <tr>
            <td><div class="brand-name">◆ SEPAKAT PROCUREMENT</div><div class="brand-sub">B2B CONTRACT EXCHANGE &amp; SETTLEMENT</div></td>
            <td class="code"><small>REF ID</small><strong>{{ $contract->contract_code }}</strong><small>Versi {{ $contract->versi ?: 1 }}</small></td>
        </tr>
    </table>

    <div class="status">● STATUS: {{ strtoupper(str_replace('_', ' ', $contract->status)) }} @if($payment) · PEMBAYARAN TERVERIFIKASI @endif</div>
    <h1>{{ strtoupper($contract->contract_name) }}</h1>
    <p class="subtitle">{{ $contract->contract_template ?: 'Perjanjian Kerja Sama Pengadaan' }} · Dibuat {{ $contract->created_at?->format('d F Y') ?: '-' }}</p>
    <div class="intro">
        Para pihak di bawah ini menyepakati kerja sama berdasarkan rincian, nilai, jadwal, dan ketentuan yang tercantum dalam dokumen ini.
        @if($contract->description)<br><strong>Ruang lingkup:</strong> {{ $contract->description }}@endif
    </div>

    <div class="clause">
        <div class="clause-title">PASAL 1 · IDENTITAS PARA PIHAK</div>
        <div class="clause-body">
            <table class="parties"><tr>
                <td><span class="party-label">PIHAK PERTAMA · CLIENT / PEMBELI</span>
                    <span class="party-name">{{ $client?->business_name ?: $client?->user_name ?: '—' }}</span>
                    <span class="party-detail">Nama akun: {{ $client?->user_name ?: '—' }}<br>Email: {{ $client?->user_email ?: '—' }}<br>NIB: {{ $client?->nib ?: 'Tidak tersedia' }}<br>Alamat: {{ $client?->business_address ?: 'Tidak tersedia' }}</span>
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
                <td><b>Tanggal mulai</b><br>{{ $contract->start_date?->format('d F Y') ?: 'Belum ditentukan' }}</td>
                <td><b>Tanggal berakhir</b><br>{{ $contract->end_date?->format('d F Y') ?: 'Belum ditentukan' }}</td>
            </tr><tr>
                <td><b>Kode kontrak</b><br>{{ $contract->contract_code }}</td>
                <td><b>Status persetujuan</b><br>{{ str_replace('_', ' ', ucfirst($contract->status)) }} @if($contract->waktu_acc) · {{ $contract->waktu_acc->format('d F Y H:i') }}@endif</td>
            </tr></table>
        </div>
    </div>

    <div class="clause">
        <div class="clause-title">PASAL 3 · RINCIAN BARANG &amp; NILAI TRANSAKSI</div>
        <div class="clause-body">
            <table class="items">
                <thead><tr><th>NO</th><th>NAMA BARANG / SPESIFIKASI</th><th>SATUAN</th><th class="num">QTY</th><th class="num">HARGA SATUAN</th><th class="num">SUBTOTAL</th></tr></thead>
                <tbody>
                @forelse($contract->items ?: [] as $index => $item)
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
                <td><b>Jadwal pengiriman</b><br>{{ $contract->jadwal_kirim?->format('d F Y') ?: 'Belum ditentukan' }}<br>{{ $contract->delivery_time ?: 'Waktu belum ditentukan' }}</td>
                <td><b>Alamat tujuan</b><br>{{ $contract->delivery_address ?: 'Belum ditentukan' }}</td>
            </tr></table>
            <p><b>Instruksi khusus:</b> {{ $contract->delivery_notes ?: 'Tidak ada instruksi khusus.' }}</p>
        </div>
    </div>

    <div class="clause">
        <div class="clause-title">PASAL 5 · SYARAT PEMBAYARAN</div>
        <div class="clause-body">
            <table class="facts"><tr>
                <td><b>Skema pembayaran</b><br>{{ str_replace('_', ' ', ucfirst($contract->payment_scheme ?: 'full_payment')) }}</td>
                <td><b>Batas pembayaran</b><br>{{ $contract->payment_due_date?->format('d F Y') ?: 'Belum ditentukan' }}</td>
            </tr></table>
            <p><b>Ketentuan:</b> {{ $contract->syarat_bayar ?: 'Tidak ada ketentuan tambahan yang dicantumkan.' }}</p>
            <p><b>Klausul penalti:</b> {{ $contract->penalty_clause ?: 'Tidak dicantumkan.' }}</p>
            @if($payment)
                <div class="note"><strong>Pembayaran terkonfirmasi.</strong> Order {{ $payment->order_id }} · {{ ucfirst($payment->provider) }} · {{ $payment->paid_at?->format('d F Y H:i') ?: 'Waktu tidak tersedia' }} · Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</div>
            @endif
        </div>
    </div>

    <div class="clause">
        <div class="clause-title">PASAL 6 · KONFIRMASI PARA PIHAK</div>
        <div class="clause-body">
            <table class="signatures"><tr>
                <td><span class="party-label">PIHAK PERTAMA · CLIENT</span><strong>{{ $client?->business_name ?: $client?->user_name ?: '—' }}</strong><span class="muted">Tanda tangan elektronik belum tersedia pada aplikasi.</span></td>
                <td><span class="party-label">PIHAK KEDUA · VENDOR</span><strong>{{ $vendor?->business_name ?: $vendor?->user_name ?: '—' }}</strong><span class="muted">Status persetujuan: {{ str_replace('_', ' ', ucfirst($contract->status)) }}. Tanda tangan elektronik belum tersedia.</span></td>
            </tr></table>
        </div>
    </div>

    <div class="clause">
        <div class="clause-title">PASAL 7 · INTEGRITAS KRIPTOGRAFIS &amp; SEPOLIA AUDIT TRAIL</div>
        <div class="clause-body">
            <p>SHA-256 digest dari data kontrak:</p>
            <div class="hash">{{ $documentHash }}</div>
            <p style="margin-top:8px"><b>Status blockchain:</b>
                @if($blockchainVerified)
                    <span class="chain">Hash cocok dengan record transaksi tersimpan.</span><br>
                    <b>Transaction hash:</b> <span class="hash">{{ $blockchainRecord->tx_hash }}</span><br>
                    <b>Status record:</b> {{ $blockchainRecord->status ?: 'Tidak tersedia' }}
                @else
                    <span class="muted">Belum ada transaksi Sepolia tervalidasi yang cocok dengan digest dokumen ini.</span>
                @endif
            </p>
        </div>
    </div>

    <div class="footer">Dokumen dibuat dari data kontrak tersimpan di SEPAKAT. Hash di atas adalah SHA-256 data kontrak; hash bukan tanda tangan digital.</div>
</body>
</html>
