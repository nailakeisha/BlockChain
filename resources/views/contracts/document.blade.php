@extends('layouts.sepakat')

@section('title', 'Contract Document - '.$contract->contract_code)

@section('content')
    <nav class="contract-breadcrumb no-print" aria-label="Breadcrumb">
        <a class="back-link" href="{{ auth()->user()->role === 'vendor' ? route('vendor.contracts.show', $contract) : route('contracts.show', $contract) }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h12"/></svg>
            <span>Back to Contract</span>
        </a>
        <span aria-hidden="true">/</span>
        <span>Document Preview</span>
    </nav>

    <section class="welcome-row document-toolbar no-print">
        <div>
            <h1>Contract Document</h1>
            <p>Review the agreement, then use your browser to print or save it as a PDF.</p>
        </div>
        @if(in_array($contract->status, ['paid','completed','active'], true))
            <a class="primary-button" href="{{ route('contracts.document.download', $contract) }}">Download PDF</a>
        @else
            <button class="primary-button" type="button" onclick="window.print()">Print Preview</button>
        @endif
    </section>

    @if ($preview)
        <div class="document-preview-notice no-print" role="status">Preview only — this contract is not signed or legally verified by SEPAKAT.</div>
    @endif

    <article class="contract-document">
        <header class="document-header">
            <div class="document-brand"><span class="document-brand-mark">S</span><span>SEPAKAT<small>BUSINESS AGREEMENT</small></span></div>
            <div class="document-code"><small>CONTRACT CODE</small><strong>{{ $contract->contract_code }}</strong></div>
        </header>

        <div class="document-status-line">
            <span>{{ str_replace('_', ' ', ucfirst($contract->status)) }}</span>
            @if ($preview)<span>Draft preview · Not signed</span>@endif
        </div>

        <h1 class="document-title">{{ $contract->contract_name }}</h1>
        @if ($contract->contract_template)<p class="document-template">{{ $contract->contract_template }}</p>@endif

        @if ($contract->description)
            <section class="document-section">
                <h2>1. Scope of Agreement</h2>
                <p class="document-preserve">{{ $contract->description }}</p>
            </section>
        @endif

        <section class="document-section">
            <h2>Parties</h2>
            <div class="document-parties">
                <div><small>CLIENT</small><strong>{{ $client?->business_name ?: $client?->user_name ?: '—' }}</strong><span>{{ $client?->business_address ?: 'Address not provided' }}</span><span>NIB: {{ $client?->nib ?: 'Not provided' }}</span></div>
                <div><small>VENDOR</small><strong>{{ $vendor?->business_name ?: $vendor?->user_name ?: '—' }}</strong><span>{{ $vendor?->business_address ?: 'Address not provided' }}</span><span>NIB: {{ $vendor?->nib ?: 'Not provided' }}</span></div>
            </div>
        </section>

        <section class="document-section">
            <h2>Contract Period</h2>
            <div class="document-facts">
                <div><small>START DATE</small><strong @if($contract->start_date) data-format-date="{{ $contract->start_date->format('Y-m-d') }}" @endif>{{ $contract->start_date?->format('d F Y') ?? 'Not specified' }}</strong></div>
                <div><small>END DATE</small><strong @if($contract->end_date) data-format-date="{{ $contract->end_date->format('Y-m-d') }}" @endif>{{ $contract->end_date?->format('d F Y') ?? 'Not specified' }}</strong></div>
                <div><small>DELIVERY DATE</small><strong @if($contract->jadwal_kirim) data-format-date="{{ $contract->jadwal_kirim->format('Y-m-d') }}" @endif>{{ $contract->jadwal_kirim?->format('d F Y') ?? 'Not specified' }}</strong></div>
                <div><small>DELIVERY TIME</small><strong>{{ $contract->delivery_time ?: 'Not specified' }}</strong></div>
            </div>
        </section>

        <section class="document-section">
            <h2>Products / Services</h2>
            <div class="document-table-wrap">
                <table class="document-table">
                    <thead><tr><th>Item</th><th>Unit</th><th>Quantity</th><th>Unit Price</th><th>Subtotal</th></tr></thead>
                    <tbody>
                        @forelse ($contract->items ?? [] as $item)
                            <tr>
                                <td>{{ $item['name'] ?? '—' }}</td>
                                <td>{{ $item['unit'] ?? '—' }}</td>
                                <td data-format-number="{{ (float) ($item['quantity'] ?? 0) }}">{{ number_format((float) ($item['quantity'] ?? 0), 2, ',', '.') }}</td>
                                <td data-format-currency="{{ (float) ($item['unit_price'] ?? 0) }}">Rp {{ number_format((float) ($item['unit_price'] ?? 0), 0, ',', '.') }}</td>
                                <td data-format-currency="{{ (float) ($item['subtotal'] ?? 0) }}">Rp {{ number_format((float) ($item['subtotal'] ?? 0), 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">No line items were provided.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="document-total"><span>Total Contract Value</span><strong data-format-currency="{{ (float) $contract->total_harga }}">Rp {{ number_format((float) $contract->total_harga, 0, ',', '.') }}</strong></div>
        </section>

        <section class="document-section">
            <h2>Delivery Terms</h2>
            <dl class="document-terms">
                <div><dt>Delivery address</dt><dd class="document-preserve">{{ $contract->delivery_address ?: 'Not specified' }}</dd></div>
                <div><dt>Special instructions</dt><dd class="document-preserve">{{ $contract->delivery_notes ?: 'None' }}</dd></div>
            </dl>
        </section>

        <section class="document-section">
            <h2>Payment Terms</h2>
            <dl class="document-terms">
                <div><dt>Payment schedule</dt><dd>{{ str_replace('_', ' ', ucfirst($contract->payment_scheme ?: 'full_payment')) }}</dd></div>
                <div><dt>Payment due date</dt><dd @if($contract->payment_due_date) data-format-date="{{ $contract->payment_due_date->format('Y-m-d') }}" @endif>{{ $contract->payment_due_date?->format('d F Y') ?? 'Not specified' }}</dd></div>
                <div><dt>Terms and conditions</dt><dd class="document-preserve">{{ $contract->syarat_bayar ?: 'Not specified' }}</dd></div>
                <div><dt>Penalty clause</dt><dd class="document-preserve">{{ $contract->penalty_clause ?: 'None' }}</dd></div>
            </dl>
        </section>

        <footer class="document-signatures">
            <div><span>CLIENT REPRESENTATIVE</span><strong>{{ $client?->business_name ?: $client?->user_name ?: '—' }}</strong><small>Signature / date</small></div>
            <div><span>VENDOR REPRESENTATIVE</span><strong>{{ $vendor?->business_name ?: $vendor?->user_name ?: '—' }}</strong><small>Signature / date</small></div>
        </footer>
        <section class="document-section">
            <h2>Document Integrity &amp; Blockchain Record</h2>
            <dl class="document-terms">
                <div><dt>SHA-256 document data</dt><dd style="word-break:break-all">{{ $documentHash }}</dd></div>
                <div><dt>Sepolia transaction</dt><dd>
                    @if($blockchainRecord && filled($blockchainRecord->tx_hash) && !str_starts_with(strtolower((string) $blockchainRecord->tx_hash), '0xtest'))
                        <a href="https://sepolia.etherscan.io/tx/{{ $blockchainRecord->tx_hash }}" target="_blank" rel="noopener">{{ $blockchainRecord->tx_hash }}</a>
                        <br><small>Status: {{ $blockchainRecord->status ?: 'Tidak tersedia' }}</small>
                    @else
                        Belum ada transaction hash Sepolia yang tervalidasi.
                    @endif
                </dd></div>
            </dl>
        </section>
        <p class="document-disclaimer">Generated from information entered by the parties. This preview is not a digital signature, independent legal review, or proof of payment.</p>
    </article>
@endsection
