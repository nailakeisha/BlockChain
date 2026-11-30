@extends('layouts.sepakat')

@section('title', 'Dashboard Vendor - SEPAKAT')

@section('content')
<section class="welcome-row">
    <div><h1>Selamat datang, {{ auth()->user()->business_name ?: auth()->user()->user_name }}</h1><p>Ringkasan kontrak dan pembayaran toko Anda.</p></div>
    <span class="dashboard-date" data-format-month-year="{{ now()->toIso8601String() }}">{{ now()->translatedFormat('F Y') }}</span>
</section>

<section class="summary-grid" aria-label="Ringkasan Vendor">
    <article class="summary-card"><div class="summary-card-top"><span class="metric-icon icon-orange">!</span></div><p>Kontrak Masuk</p><strong class="metric-value">{{ number_format($incomingCount) }}</strong><small>Menunggu tindak lanjut</small></article>
    <article class="summary-card"><div class="summary-card-top"><span class="metric-icon icon-blue">A</span></div><p>Kontrak Aktif</p><strong class="metric-value">{{ number_format($activeCount) }}</strong><small>Sedang berjalan</small></article>
    <article class="summary-card"><div class="summary-card-top"><span class="metric-icon icon-green">Rp</span></div><p>Pembayaran Diterima</p><strong class="metric-value metric-currency">Rp {{ number_format((float) $paidValue, 0, ',', '.') }}</strong><small>Berstatus berhasil</small></article>
    <article class="summary-card"><div class="summary-card-top"><span class="metric-icon icon-purple">#</span></div><p>Total Transaksi</p><strong class="metric-value">{{ number_format($transactionCount) }}</strong><small>Riwayat pembayaran</small></article>
</section>

<div class="dashboard-columns">
    <section class="activity-card">
        <div class="card-heading"><h2>Kontrak Masuk</h2><x-button href="{{ route('vendor.contracts') }}" variant="ghost" size="sm">Lihat Semua</x-button></div>
        <div class="activity-table-wrap">
            <table class="activity-table"><thead><tr><th>Klien</th><th>Produk/SKU</th><th>Jumlah</th><th>Total Nilai</th><th>Aksi</th></tr></thead><tbody>
            @forelse($incomingContracts as $contract)
                @php($items = $contract->items ?: [])
                <tr>
                    <td>{{ $contract->client?->business_name ?: $contract->client?->user_name }}<small>{{ $contract->contract_name }} · {{ $contract->contract_code }}</small></td>
                    <td>{{ collect($items)->pluck('name')->filter()->join(', ') ?: '—' }}</td>
                    <td>{{ collect($items)->sum(fn ($item) => (float) ($item['quantity'] ?? 0)) ?: '—' }}</td>
                    <td>Rp {{ number_format((float) $contract->total_harga, 0, ',', '.') }}</td>
                    <td><x-button href="{{ route('vendor.contracts.show', $contract) }}" variant="ghost" size="sm">Detail</x-button></td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty-state"><strong>Belum ada kontrak masuk</strong><span>Kontrak yang diajukan klien akan tampil di sini.</span></div></td></tr>
            @endforelse
            </tbody></table>
        </div>
    </section>
    <aside class="dashboard-side-panels">
        <section class="side-card spending-card"><div class="side-card-heading"><h2>Proyeksi Pendapatan</h2><span>{{ now()->format('Y') }}</span></div>
            @php($projection = $monthlyProjection->sum(fn ($contract) => (float) $contract->total_harga))
            <strong class="metric-value">Rp {{ number_format($projection, 0, ',', '.') }}</strong>
            <p>Nilai kontrak tahun ini yang belum dibatalkan atau ditolak.</p>
        </section>
    </aside>
</div>
@endsection
