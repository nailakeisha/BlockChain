@extends('layouts.sepakat')

@section('title', $contract->contract_name.' - SEPAKAT')

@section('content')
    @php($counterparty = auth()->user()->role === 'vendor' ? $contract->client : $contract->vendor)
    <div class="page-back"><a href="{{ route('contracts.index') }}">← {{ __('pages.contract_detail.back') }}</a></div>
    <section class="welcome-row">
        <div>
            <h1>{{ $contract->contract_name }}</h1>
            <p>{{ $contract->contract_code }} · {{ $counterparty?->business_name ?: $counterparty?->user_name }}</p>
        </div>
        <div class="contract-detail-actions">
            <x-button href="{{ route('contracts.document', $contract) }}" variant="secondary">{{ __('pages.contract_detail.preview') }}</x-button>
            @if(auth()->user()->role === 'client' && in_array($contract->status, ['approved', 'awaiting_payment', 'active', 'paid', 'completed'], true))
                <x-button href="{{ route('contracts.payment', $contract) }}" variant="secondary">{{ __('pages.contract_detail.payment') }}</x-button>
            @endif
            @if($canEditContract)
                <x-button href="{{ route('contracts.edit', $contract) }}" variant="primary">{{ __('pages.contract_detail.edit') }}</x-button>
            @endif
        </div>
    </section>
    @if ($hasVendorApproved)
        <x-alert type="info">Vendor telah menyetujui kontrak ini. Isi kontrak tidak dapat diubah lagi.</x-alert>
    @elseif ($isContractLocked)
        <x-alert type="info">Dokumen kontrak telah dikunci dan tidak dapat diubah.</x-alert>
    @endif

    <div class="contract-detail-grid">
        <section class="contract-form-card">
            <div class="form-section-heading"><span class="form-section-dot"></span><div><h2>{{ __('pages.contract_detail.heading') }}</h2><p>{{ __('pages.contract_detail.description') }}</p></div></div>
            <dl class="contract-details">
                <div><dt>{{ __('pages.contract_detail.code') }}</dt><dd>{{ $contract->contract_code }}</dd></div>
                <div><dt>{{ auth()->user()->role === 'vendor' ? __('pages.contract_detail.client') : __('pages.contract_detail.vendor') }}</dt><dd>{{ $counterparty?->business_name ?: $counterparty?->user_name }}</dd></div>
                <div><dt>{{ __('pages.contract_detail.status') }}</dt><dd><x-status-badge :status="$contract->display_status" /></dd></div>
                <div><dt>Status Pembayaran</dt><dd>{{ $paymentStatus }}</dd></div>
                <div>
                    <dt>Persetujuan Vendor</dt>
                    <dd>
                        {{ $vendorDecision['status'] === 'approved' ? 'Disetujui' : ($vendorDecision['status'] === 'rejected' ? 'Ditolak' : 'Menunggu Persetujuan') }}
                        @if ($vendorDecision['at'])
                            · {{ $vendorDecision['at']->timezone('Asia/Jakarta')->translatedFormat('j F Y, H:i') }} WIB
                        @endif
                    </dd>
                </div>
                <div><dt>{{ __('pages.contract_detail.total') }}</dt><dd data-format-currency="{{ $contract->total_harga }}">Rp {{ number_format($contract->total_harga, 0, ',', '.') }}</dd></div>
                <div><dt>{{ __('pages.contract_detail.start_date') }}</dt><dd @if($contract->start_date) data-format-date="{{ $contract->start_date->format('Y-m-d') }}" @endif>{{ $contract->start_date?->translatedFormat('d F Y') ?? __('pages.contract_detail.not_set') }}</dd></div>
                <div><dt>{{ __('pages.contract_detail.end_date') }}</dt><dd @if($contract->end_date) data-format-date="{{ $contract->end_date->format('Y-m-d') }}" @endif>{{ $contract->end_date?->translatedFormat('d F Y') ?? __('pages.contract_detail.not_set') }}</dd></div>
                <div class="detail-description"><dt>{{ __('pages.contract_detail.description_field') }}</dt><dd>{{ $contract->description ?: __('pages.contract_detail.no_description') }}</dd></div>
                <div><dt>{{ __('pages.contract_detail.created') }}</dt><dd data-format-date="{{ $contract->created_at->toIso8601String() }}" data-format-date-kind="timestamp">{{ $contract->created_at->translatedFormat('d F Y') }}</dd></div>
            </dl>
        </section>

        <aside class="contract-form-card status-management-card">
            <div class="form-section-heading"><span class="form-section-dot dot-green"></span><div><h2>{{ __('pages.contract_detail.manage_status') }}</h2><p>{{ __('pages.contract_detail.update_status_description') }}</p></div></div>
            @if(auth()->user()->role === 'vendor')
                @if(in_array($contract->status, ['draft','pending_review','revision'], true))
            <form method="POST" action="{{ route('contracts.status', $contract) }}" class="status-update-form">
                @csrf
                @method('PATCH')
                <label class="form-field"><span>{{ __('pages.contract_detail.review_status') }}</span><select name="status"><option value="approved">Setujui</option><option value="revision">Minta Revisi</option><option value="rejected">Tolak</option></select></label>
                @error('status')<small class="field-error">{{ $message }}</small>@enderror
                <x-button type="submit" variant="primary">Perbarui Status</x-button>
            </form>
                @else
                <div class="payment-info-note">{{ __('pages.contract_detail.vendor_review_closed') }}</div>
                @endif
            @else
            <div class="payment-info-note">{{ __('pages.contract_detail.client_status_note') }}</div>
            @endif
            <div class="contract-created-note"><span>{{ __('pages.contract_detail.created') }} </span><time data-format-date="{{ $contract->created_at->toIso8601String() }}" data-format-date-kind="timestamp" data-format-date-time="true">{{ $contract->created_at->timezone('Asia/Jakarta')->translatedFormat('j F Y, H:i') }} WIB</time><span> · {{ __('pages.contract_detail.last_updated') }} </span><time data-format-date="{{ $contract->updated_at->toIso8601String() }}" data-format-date-kind="timestamp" data-format-date-time="true">{{ $contract->updated_at->timezone('Asia/Jakarta')->translatedFormat('j F Y, H:i') }} WIB</time></div>
        </aside>
    </div>
@endsection
