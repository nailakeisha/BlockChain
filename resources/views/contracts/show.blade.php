@extends('layouts.sepakat')

@section('title', $contract->contract_name.' - SEPAKAT')

@section('content')
    @php($counterparty = auth()->user()->role === 'vendor' ? $contract->client : $contract->vendor)
    <div class="page-back"><a href="{{ route('contracts.index') }}">← Back to My Contracts</a></div>
    <section class="welcome-row">
        <div>
            <h1>{{ $contract->contract_name }}</h1>
            <p>{{ $contract->contract_code }} · {{ $counterparty?->business_name ?: $counterparty?->user_name }}</p>
        </div>
        <div class="contract-detail-actions">
            <a class="secondary-button" href="{{ route('contracts.document', $contract) }}">Preview Document</a>
            <a class="secondary-button" href="{{ route('contracts.payment', $contract) }}">Payment</a>
            <a class="primary-button" href="{{ route('contracts.edit', $contract) }}">Edit Contract</a>
        </div>
    </section>

    <div class="contract-detail-grid">
        <section class="contract-form-card">
            <div class="form-section-heading"><span class="form-section-dot"></span><div><h2>Contract Details</h2><p>Agreement information and current status.</p></div></div>
            <dl class="contract-details">
                <div><dt>Contract Code</dt><dd>{{ $contract->contract_code }}</dd></div>
                <div><dt>{{ auth()->user()->role === 'vendor' ? 'Client' : 'Vendor' }}</dt><dd>{{ $counterparty?->business_name ?: $counterparty?->user_name }}</dd></div>
                <div><dt>Status</dt><dd><span class="status-badge status-{{ $contract->status }}">{{ str_replace('_', ' ', ucfirst($contract->status)) }}</span></dd></div>
                <div><dt>Total Value</dt><dd data-format-currency="{{ $contract->total_harga }}">Rp {{ number_format($contract->total_harga, 0, ',', '.') }}</dd></div>
                <div><dt>Start Date</dt><dd @if($contract->start_date) data-format-date="{{ $contract->start_date->format('Y-m-d') }}" @endif>{{ $contract->start_date?->format('d F Y') ?? 'Not set' }}</dd></div>
                <div><dt>End Date</dt><dd @if($contract->end_date) data-format-date="{{ $contract->end_date->format('Y-m-d') }}" @endif>{{ $contract->end_date?->format('d F Y') ?? 'Not set' }}</dd></div>
                <div class="detail-description"><dt>Description</dt><dd>{{ $contract->description ?: 'No description provided.' }}</dd></div>
                <div><dt>Created</dt><dd data-format-date="{{ $contract->created_at->toIso8601String() }}" data-format-date-kind="timestamp">{{ $contract->created_at->format('d F Y') }}</dd></div>
            </dl>
        </section>

        <aside class="contract-form-card status-management-card">
            <div class="form-section-heading"><span class="form-section-dot dot-green"></span><div><h2>Manage Status</h2><p>Update the current contract status.</p></div></div>
            @if(auth()->user()->role === 'vendor')
                @if(in_array($contract->status, ['draft','pending_review','revision'], true))
            <form method="POST" action="{{ route('contracts.status', $contract) }}" class="status-update-form">
                @csrf
                @method('PATCH')
                <label class="form-field"><span>Status Review</span><select name="status"><option value="approved">Setujui</option><option value="revision">Minta Revisi</option><option value="rejected">Tolak</option></select></label>
                @error('status')<small class="field-error">{{ $message }}</small>@enderror
                <button class="primary-button" type="submit">Update Status</button>
            </form>
                @else
                <div class="payment-info-note">Kontrak tidak lagi dalam status tinjauan Vendor.</div>
                @endif
            @else
            <div class="payment-info-note">Status contract ditinjau oleh Vendor. Client tidak dapat mengubah status.</div>
            @endif
            <div class="contract-created-note"><span>Created </span><time data-format-date="{{ $contract->created_at->toIso8601String() }}" data-format-date-kind="timestamp" data-format-date-time="true">{{ $contract->created_at->format('d M Y H:i') }}</time><span> · Last updated </span><time data-format-date="{{ $contract->updated_at->toIso8601String() }}" data-format-date-kind="timestamp" data-format-date-time="true">{{ $contract->updated_at->format('d M Y H:i') }}</time></div>
        </aside>
    </div>
@endsection
