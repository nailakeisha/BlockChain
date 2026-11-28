@extends('layouts.sepakat')
@section('title', 'Pembayaran Diterima - SEPAKAT')
@section('content')
<section class="welcome-row"><div><h1>Pembayaran Diterima</h1><p>Riwayat pembayaran untuk kontrak toko Anda.</p></div></section>
<section class="summary-grid">
    <article class="summary-card"><p>Berhasil</p><strong class="metric-value">{{ number_format($paidCount) }}</strong></article>
    <article class="summary-card"><p>Menunggu</p><strong class="metric-value">{{ number_format($pendingCount) }}</strong></article>
    <article class="summary-card"><p>Total Transaksi</p><strong class="metric-value">{{ number_format($transactionCount) }}</strong></article>
    <article class="summary-card"><p>Nilai Dibayar</p><strong class="metric-value metric-currency">Rp {{ number_format((float) $paidValue, 0, ',', '.') }}</strong></article>
</section>
<section class="activity-card payments-list-card">
    <form class="contracts-toolbar" method="GET"><input type="search" name="q" value="{{ $search }}" placeholder="Cari ID atau kode kontrak"><select name="status"><option value="">Semua status</option>@foreach(['pending','paid','failed','refunded','disputed'] as $item)<option value="{{ $item }}" @selected($status === $item)>{{ ucfirst($item) }}</option>@endforeach</select><button class="primary-button" type="submit">Filter</button></form>
    <div class="activity-table-wrap"><table class="activity-table payments-table"><thead><tr><th>ID Pembayaran</th><th>Kode Kontrak</th><th>Klien</th><th>Tanggal</th><th>Metode</th><th>Status</th><th>Jumlah</th></tr></thead><tbody>
    @forelse($payments as $payment)
        <tr><td>{{ $payment->order_id }}</td><td><a class="table-contract-link" href="{{ route('vendor.contracts.show', $payment->contract) }}">{{ $payment->contract->contract_code }}</a></td><td>{{ $payment->contract->client?->business_name ?: $payment->contract->client?->user_name }}</td><td>{{ $payment->paid_at?->format('d M Y') ?: $payment->created_at?->format('d M Y') }}</td><td>{{ $payment->payment_type ?: '—' }}</td><td><span class="status-badge payment-status-{{ $payment->status }}">{{ ucfirst($payment->status) }}</span></td><td>Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td></tr>
    @empty
        <tr><td colspan="7"><div class="empty-state"><strong>Belum ada pembayaran</strong><span>Transaksi pembayaran akan tampil setelah dikonfirmasi oleh gateway.</span></div></td></tr>
    @endforelse
    </tbody></table></div>
    @if($payments->hasPages())<div class="contracts-pagination"><span>Showing {{ $payments->firstItem() }}–{{ $payments->lastItem() }} of {{ $payments->total() }}</span>{{ $payments->links() }}</div>@endif
</section>
@endsection
