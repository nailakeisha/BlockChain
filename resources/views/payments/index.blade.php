@extends('layouts.sepakat')

@section('title', 'Riwayat Pembayaran - SEPAKAT')

@section('content')
    <section class="welcome-row">
        <div><h1>Riwayat Pembayaran</h1><p>Catatan pembayaran untuk kontrak yang Anda ikuti.</p></div>
    </section>

    <section class="activity-card payments-list-card">
        <div class="contracts-toolbar">
            <div><h2>Pembayaran</h2><p>{{ $payments->total() }} transaksi</p></div>
        </div>
        <div class="activity-table-wrap">
            <table class="activity-table payments-table">
                <thead><tr><th>Kontrak</th><th>ID Pesanan</th><th>Penyedia</th><th>Status</th><th>Jumlah (IDR)</th><th>Waktu Pembayaran</th><th>Tindakan</th></tr></thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td><a class="table-contract-link" href="{{ route('contracts.show', $payment->contract) }}">{{ $payment->contract->contract_name }}</a><small>{{ $payment->contract->contract_code }}</small></td>
                            <td>{{ $payment->order_id }}</td>
                            <td>{{ ucfirst($payment->provider) }}</td>
                            <td><x-status-badge :status="$payment->status" /></td>
                            <td data-format-currency="{{ (float) $payment->amount }}">{{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                            <td @if($payment->paid_at) data-format-date="{{ $payment->paid_at->toIso8601String() }}" data-format-date-kind="timestamp" data-format-date-time="true" @endif>{{ $payment->paid_at ? $payment->paid_at->timezone('Asia/Jakarta')->translatedFormat('j F Y, H:i').' WIB' : '—' }}</td>
                            <td><x-button href="{{ route('contracts.payment', $payment->contract) }}" variant="ghost" size="sm">Detail</x-button></td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-empty-state title="Belum ada transaksi" description="Pembayaran akan tampil setelah klien memulai proses pembayaran." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($payments->hasPages())
            <div class="contracts-pagination">
                <span>Menampilkan {{ $payments->firstItem() }}–{{ $payments->lastItem() }} dari {{ $payments->total() }} transaksi</span>
                {{ $payments->links() }}
            </div>
        @endif
    </section>
@endsection
