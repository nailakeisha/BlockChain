@extends('layouts.sepakat')
@section('title', $contract->contract_name.' - SEPAKAT')
@section('content')
@php
    $vendorDecisionLabel = $vendorDecision['status'] === 'approved'
        ? 'Disetujui'
        : ($vendorDecision['status'] === 'rejected' ? 'Ditolak' : 'Menunggu Persetujuan');
    $vendorDecisionTime = $vendorDecision['at']
        ? $vendorDecision['at']->timezone('Asia/Jakarta')->translatedFormat('j F Y, H:i').' WIB'
        : null;
@endphp
<div class="page-back"><a href="{{ route('vendor.contracts') }}">← Kembali ke Kontrak Masuk</a></div>
<section class="welcome-row"><div><h1>{{ $contract->contract_name }}</h1><p>{{ $contract->contract_code }} · {{ $contract->client?->business_name ?: $contract->client?->user_name }}</p></div><div class="contract-detail-actions"><x-button href="{{ route('contracts.payment', $contract) }}" variant="secondary">Pembayaran</x-button><x-button href="{{ route('contracts.document', $contract) }}" variant="secondary">Dokumen</x-button></div></section>
@if ($hasVendorApproved)
    <x-alert type="info">Vendor telah menyetujui kontrak ini. Isi kontrak tidak dapat diubah lagi.</x-alert>
@endif
<div class="contract-detail-grid">
    <section class="contract-form-card">
        <div class="form-section-heading"><div><h2>Rincian Kontrak</h2><p>Informasi pihak, produk, biaya, pengiriman, dan pembayaran.</p></div></div>
        <dl class="contract-details">
            <div><dt>Klien</dt><dd>{{ $contract->client?->business_name ?: $contract->client?->user_name }}</dd></div>
            <div><dt>Status</dt><dd><x-status-badge :status="$contract->display_status" /></dd></div>
            <div><dt>Status Pembayaran</dt><dd>{{ $paymentStatus }}</dd></div>
            <div><dt>Persetujuan Vendor</dt><dd>{{ $vendorDecisionLabel }}{{ $vendorDecisionTime ? ' · '.$vendorDecisionTime : '' }}</dd></div>
            <div><dt>Total Nilai</dt><dd>Rp {{ number_format((float) $contract->total_harga, 0, ',', '.') }}</dd></div>
            <div><dt>Pengiriman</dt><dd>{{ $contract->delivery_address ?: ($contract->jadwal_kirim?->format('d M Y') ?: 'Belum ditentukan') }}</dd></div>
            <div><dt>Syarat Pembayaran</dt><dd>{{ $contract->syarat_bayar ?: 'Belum ditentukan' }}</dd></div>
            @php($items = $contract->items ?: [])
            <div class="detail-description"><dt>Produk</dt><dd>
                @if(count($items) > 0)
                    @foreach($items as $item)
                        {{ $item['name'] ?? '-' }} · {{ $item['quantity'] ?? 0 }} {{ $item['unit'] ?? '' }} · Rp {{ number_format((float) ($item['subtotal'] ?? 0), 0, ',', '.') }}<br>
                    @endforeach
                @else
                    Tidak ada item produk.
                @endif
            </dd></div>
        </dl>
    </section>
    <aside class="contract-form-card status-management-card">
        <div class="form-section-heading"><div><h2>Tindak Kontrak</h2><p>Tindakan hanya tersedia pada status tinjauan.</p></div></div>
        @if(in_array($contract->status, ['draft','pending_review','revision'], true))
        <form method="POST" action="{{ route('vendor.contracts.status', $contract) }}" class="status-update-form">
            @csrf @method('PATCH')
            <label class="form-field"><span>Keputusan</span><select name="status"><option value="approved">Setujui</option><option value="revision">Minta Revisi</option><option value="rejected">Tolak</option></select></label>
            <label class="form-field"><span>Catatan</span><textarea name="note" maxlength="2000"></textarea></label>
            <x-button type="submit" variant="primary">Simpan Keputusan</x-button>
        </form>
        @else
        <p>Kontrak tidak lagi dalam status tinjauan.</p>
        @endif
    </aside>
</div>
@endsection
