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
        <select name="status"><option value="">Semua status</option>@foreach($statuses as $item)<option value="{{ $item }}" @selected($status === $item)>{{ \App\Support\StatusPresenter::label($item) }}</option>@endforeach</select>
        <input type="date" name="from" value="{{ $from }}">
        <input type="date" name="to" value="{{ $to }}">
        <x-button type="submit" variant="primary" size="sm">Terapkan Filter</x-button>
    </form>
    <div class="activity-table-wrap"><table class="activity-table"><thead><tr><th>Klien</th><th>Kontrak</th><th>Status</th><th>Total</th><th>Tanggal</th><th>Aksi</th></tr></thead><tbody>
    @forelse($contracts as $contract)
        <tr><td>{{ $contract->client?->business_name ?: $contract->client?->user_name }}</td><td><a class="table-contract-link" href="{{ route('vendor.contracts.show', $contract) }}">{{ $contract->contract_name }}</a><small>{{ $contract->contract_code }}</small></td><td><x-status-badge :status="$contract->display_status" /></td><td>Rp {{ number_format((float) $contract->total_harga, 0, ',', '.') }}</td><td>{{ $contract->created_at?->translatedFormat('d F Y') }}</td><td><x-button href="{{ route('vendor.contracts.show', $contract) }}" variant="ghost" size="sm">Detail</x-button></td></tr>
    @empty
        <tr><td colspan="6"><div class="empty-state"><strong>Tidak ada kontrak</strong><span>Gunakan filter lain atau tunggu kontrak baru dari klien.</span></div></td></tr>
    @endforelse
    </tbody></table></div>
    @if($contracts->hasPages())<div class="contracts-pagination"><span>Showing {{ $contracts->firstItem() }}–{{ $contracts->lastItem() }} of {{ $contracts->total() }}</span>{{ $contracts->links() }}</div>@endif
</section>
@endsection
