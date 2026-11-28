@extends('layouts.sepakat')

@section('title', 'Kontrak Masuk - SEPAKAT')
@section('content')
<section class="welcome-row"><div><h1>Kontrak Masuk</h1><p>Daftar kontrak yang diajukan klien kepada toko Anda.</p></div></section>
<section class="summary-grid" aria-label="Ringkasan kontrak">
    @foreach(['pending' => 'Menunggu', 'approved' => 'Disetujui', 'active' => 'Aktif', 'completed' => 'Selesai', 'rejected' => 'Ditolak'] as $key => $label)
    <article class="summary-card"><p>{{ $label }}</p><strong class="metric-value">{{ number_format($summary[$key]) }}</strong></article>
    @endforeach
</section>
<section class="activity-card">
    <form class="contracts-toolbar" method="GET">
        <input class="search-box" type="search" name="q" value="{{ $search }}" placeholder="Cari kontrak atau klien">
        <select name="status"><option value="">Semua status</option>@foreach($statuses as $item)<option value="{{ $item }}" @selected($status === $item)>{{ str_replace('_', ' ', ucfirst($item)) }}</option>@endforeach</select>
        <input type="date" name="from" value="{{ $from }}">
        <input type="date" name="to" value="{{ $to }}">
        <button class="primary-button" type="submit">Filter</button>
    </form>
    <div class="activity-table-wrap"><table class="activity-table"><thead><tr><th>Klien</th><th>Kontrak</th><th>Status</th><th>Total</th><th>Tanggal</th><th>Aksi</th></tr></thead><tbody>
    @forelse($contracts as $contract)
        <tr><td>{{ $contract->client?->business_name ?: $contract->client?->user_name }}</td><td><a class="table-contract-link" href="{{ route('vendor.contracts.show', $contract) }}">{{ $contract->contract_name }}</a><small>{{ $contract->contract_code }}</small></td><td><span class="status-badge status-{{ $contract->status }}">{{ str_replace('_', ' ', ucfirst($contract->status)) }}</span></td><td>Rp {{ number_format((float) $contract->total_harga, 0, ',', '.') }}</td><td>{{ $contract->created_at?->format('d M Y') }}</td><td><a class="table-action-link" href="{{ route('vendor.contracts.show', $contract) }}">Detail</a></td></tr>
    @empty
        <tr><td colspan="6"><div class="empty-state"><strong>Tidak ada kontrak</strong><span>Gunakan filter lain atau tunggu kontrak baru dari klien.</span></div></td></tr>
    @endforelse
    </tbody></table></div>
    @if($contracts->hasPages())<div class="contracts-pagination"><span>Showing {{ $contracts->firstItem() }}–{{ $contracts->lastItem() }} of {{ $contracts->total() }}</span>{{ $contracts->links() }}</div>@endif
</section>
@endsection
