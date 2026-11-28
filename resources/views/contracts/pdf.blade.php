<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kontrak {{ $contract->contract_code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 18px; text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 7px; text-align: left; }
        th { background: #15345f; color: #fff; }
        .header { border-bottom: 2px solid #15345f; padding-bottom: 10px; margin-bottom: 18px; }
        .total { text-align: right; font-size: 14px; margin-top: 12px; }
        .hash { font-size: 8px; word-break: break-all; margin-top: 30px; }
    </style>
</head>
<body>
    <div class="header"><strong>SEPAKAT PROCUREMENT</strong><br><small>{{ $contract->contract_code }}</small></div>
    <h1>{{ $contract->contract_name }}</h1>
    <p><strong>Klien:</strong> {{ $client?->business_name ?: $client?->user_name }}</p>
    <p><strong>Vendor:</strong> {{ $vendor?->business_name ?: $vendor?->user_name }}</p>
    <p><strong>Periode:</strong> {{ $contract->start_date?->format('d F Y') ?: '-' }} s/d {{ $contract->end_date?->format('d F Y') ?: '-' }}</p>
    @if($contract->description)<p><strong>Ruang lingkup:</strong> {{ $contract->description }}</p>@endif
    <table>
        <thead><tr><th>Produk</th><th>Unit</th><th>Jumlah</th><th>Harga Satuan</th><th>Subtotal</th></tr></thead>
        <tbody>
        @forelse($contract->items ?: [] as $item)
            <tr>
                <td>{{ $item['name'] ?? '-' }}</td><td>{{ $item['unit'] ?? '-' }}</td><td>{{ $item['quantity'] ?? 0 }}</td>
                <td>Rp {{ number_format((float) ($item['unit_price'] ?? 0), 0, ',', '.') }}</td>
                <td>Rp {{ number_format((float) ($item['subtotal'] ?? 0), 0, ',', '.') }}</td>
            </tr>
        @empty
            <tr><td colspan="5">Tidak ada rincian produk.</td></tr>
        @endforelse
        </tbody>
    </table>
    <p class="total"><strong>Total: Rp {{ number_format((float) $contract->total_harga, 0, ',', '.') }}</strong></p>
    <p><strong>Alamat Pengiriman:</strong> {{ $contract->delivery_address ?: '-' }}</p>
    <p><strong>Instruksi:</strong> {{ $contract->delivery_notes ?: '-' }}</p>
    <p><strong>Syarat Pembayaran:</strong> {{ $contract->syarat_bayar ?: '-' }}</p>
    <p class="hash"><strong>SHA-256 data kontrak:</strong> {{ $documentHash }}</p>
</body>
</html>
