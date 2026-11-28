@extends('layouts.sepakat')

@section('title', ($contract->exists ? 'Edit Contract' : 'Create Contract').' - SEPAKAT')

@section('content')
    @php
        $selectedCounterparty = auth()->user()->role === 'vendor' ? $contract->client_id : $contract->vendor_id;
        $selectedVendorId = old('counterparty_id', $selectedCounterpartyId ?? $selectedCounterparty);
        $selectedVendor = $counterparties->firstWhere('user_id', $selectedVendorId);
        $itemRows = old('items');
        if (! is_array($itemRows)) {
            $itemRows = $contract->items ?: [['name' => '', 'unit' => '', 'quantity' => '', 'unit_price' => '']];
        }
    @endphp

    <nav class="contract-breadcrumb" aria-label="Breadcrumb">
        <a class="back-link" href="{{ $contract->exists ? route('contracts.show', $contract) : route('contracts.index') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h12"/></svg>
            <span>Back to {{ $contract->exists ? 'Contract Details' : 'My Contracts' }}</span>
        </a>
        <span aria-hidden="true">/</span>
        <span>{{ $contract->exists ? 'Edit Contract' : 'New Contract' }}</span>
    </nav>

    <section class="welcome-row contract-form-heading">
        <div>
            <div class="contract-title-line">
                <h1>{{ $contract->exists ? 'Edit Contract' : 'Create New Contract' }}</h1>
                @if ($contract->exists)
                    <span class="status-badge status-{{ $contract->status }}">{{ str_replace('_', ' ', ucfirst($contract->status)) }}</span>
                @else
                    <span class="status-badge status-draft">Draft</span>
                @endif
            </div>
            <p>{{ $contract->exists ? 'Update your agreement details and terms.' : 'Create a business agreement with a registered vendor.' }}</p>
        </div>
        <span class="contract-security-note"><span aria-hidden="true">●</span> Keep your agreement details accurate</span>
    </section>

    <nav class="contract-steps" aria-label="Contract form sections">
        <a class="contract-step is-active" href="#contract-information"><span>1</span><span><small>STEP 1</small>Contract Information</span></a>
        <a class="contract-step" href="#product-details"><span>2</span><span><small>STEP 2</small>Product Details</span></a>
        <a class="contract-step" href="#delivery-payment"><span>3</span><span><small>STEP 3</small>Delivery &amp; Payment</span></a>
        <a class="contract-step" href="#contract-review"><span>4</span><span><small>STEP 4</small>Review Contract</span></a>
    </nav>

    <div class="contract-workspace">
        <div class="contract-main-column">
            <form class="contract-form-card contract-editor" method="POST" action="{{ $contract->exists ? route('contracts.update', $contract) : route('contracts.store') }}">
                @csrf
                @if ($contract->exists) @method('PUT') @endif

                <section class="contract-editor-section" id="contract-information">
                    <div class="form-section-heading">
                        <span class="form-section-dot"></span>
                        <div><h2>Contract Information</h2><p>Enter the basic information for this agreement.</p></div>
                    </div>
                    <div class="form-grid">
                        <label class="form-field form-field-full">
                            <span>Contract Name <b>*</b></span>
                            <input type="text" name="contract_name" value="{{ old('contract_name', $contract->contract_name) }}" required maxlength="150" autocomplete="off" placeholder="e.g. Coffee Bean Supply Agreement">
                            @error('contract_name')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="form-field">
                            <span>Contract Template</span>
                            <input type="text" name="contract_template" value="{{ old('contract_template', $contract->contract_template ?? 'Goods Supply Agreement') }}" maxlength="100" placeholder="e.g. Goods Supply Agreement">
                            @error('contract_template')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="form-field">
                            <span>{{ ucfirst($counterpartyRole) }} <b>*</b></span>
                            <select name="counterparty_id" required data-contract-vendor>
                                <option value="">Select a {{ $counterpartyRole }}</option>
                                @foreach ($counterparties as $counterparty)
                                    <option value="{{ $counterparty->user_id }}" @selected((string) $selectedVendorId === (string) $counterparty->user_id)>
                                        {{ $counterparty->business_name ?: $counterparty->user_name }}
                                    </option>
                                @endforeach
                            </select>
                            @if ($counterparties->isEmpty())
                                <small class="field-hint">No {{ $counterpartyRole }} accounts are registered yet. Add vendors in Vendor Directory or seed local demo vendors.</small>
                            @endif
                            @error('counterparty_id')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="form-field">
                            <span>Contract Code</span>
                            <input type="text" value="{{ $contract->exists ? $contract->contract_code : 'Generated after saving' }}" disabled>
                            <small class="field-hint">Generated automatically when the contract is saved.</small>
                        </label>
                        <label class="form-field">
                            <span>Contract Start Date</span>
                            <input type="date" name="start_date" value="{{ old('start_date', $contract->start_date?->format('Y-m-d')) }}">
                            @error('start_date')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="form-field">
                            <span>Contract End Date</span>
                            <input type="date" name="end_date" value="{{ old('end_date', $contract->end_date?->format('Y-m-d')) }}">
                            @error('end_date')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="form-field form-field-full">
                            <span>Contract Scope &amp; Description</span>
                            <textarea name="description" rows="3" maxlength="10000" placeholder="Describe the agreement and the goods or services covered.">{{ old('description', $contract->description) }}</textarea>
                            @error('description')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                    </div>
                </section>

                <section class="contract-editor-section" aria-labelledby="business-information-heading">
                    <div class="form-section-heading">
                        <span class="form-section-dot dot-green"></span>
                        <div><h2 id="business-information-heading">Business Information</h2><p>Details are shown from your registered account.</p></div>
                    </div>
                    <dl class="business-info-grid">
                        <div><dt>Business Entity</dt><dd>{{ auth()->user()->business_name ?: auth()->user()->user_name }}</dd></div>
                        <div><dt>NIB</dt><dd>{{ auth()->user()->nib ?: 'Not provided' }}</dd></div>
                        <div class="business-info-wide"><dt>Registered Address</dt><dd>{{ auth()->user()->business_address ?: 'Not provided' }}</dd></div>
                    </dl>
                </section>

                <section class="contract-editor-section" id="product-details">
                    <div class="form-section-heading form-section-heading-row">
                        <div class="form-section-title">
                            <span class="form-section-dot dot-purple"></span>
                            <div><h2>Product Details</h2><p>Add the items covered by this agreement. Total is calculated from line items.</p></div>
                        </div>
                        <button class="secondary-button" type="button" data-add-contract-item>+ Add Product</button>
                    </div>
                    <div class="contract-items" data-contract-items>
                        @foreach ($itemRows as $itemIndex => $item)
                            <div class="contract-item-row" data-contract-item>
                                <label class="form-field item-name-field">
                                    <span>Product Name</span>
                                    <input type="text" name="items[{{ $itemIndex }}][name]" value="{{ is_array($item) ? ($item['name'] ?? '') : '' }}" maxlength="150" placeholder="Product or service">
                                    @if ($errors->first("items.$itemIndex.name"))<small class="field-error">{{ $errors->first("items.$itemIndex.name") }}</small>@endif
                                </label>
                                <label class="form-field item-unit-field">
                                    <span>Unit</span>
                                    <input type="text" name="items[{{ $itemIndex }}][unit]" value="{{ is_array($item) ? ($item['unit'] ?? '') : '' }}" maxlength="30" placeholder="pcs">
                                </label>
                                <label class="form-field item-quantity-field">
                                    <span>Quantity</span>
                                    <input type="number" name="items[{{ $itemIndex }}][quantity]" data-item-quantity value="{{ is_array($item) ? ($item['quantity'] ?? '') : '' }}" min="0.01" step="0.01" placeholder="1">
                                    @if ($errors->first("items.$itemIndex.quantity"))<small class="field-error">{{ $errors->first("items.$itemIndex.quantity") }}</small>@endif
                                </label>
                                <label class="form-field item-price-field">
                                    <span>Unit Price (IDR)</span>
                                    <input type="number" name="items[{{ $itemIndex }}][unit_price]" data-item-price value="{{ is_array($item) ? ($item['unit_price'] ?? '') : '' }}" min="0.01" step="0.01" placeholder="0">
                                    @if ($errors->first("items.$itemIndex.unit_price"))<small class="field-error">{{ $errors->first("items.$itemIndex.unit_price") }}</small>@endif
                                </label>
                                <button class="item-remove-button" type="button" aria-label="Remove product">×</button>
                            </div>
                        @endforeach
                    </div>
                    @error('items')<small class="field-error">{{ $message }}</small>@enderror
                    <label class="form-field contract-total-field">
                        <span>Total Contract Value (IDR) <b>*</b></span>
                        <input id="contract-total" data-contract-total type="number" name="total_harga" value="{{ old('total_harga', $contract->total_harga ?? '') }}" min="0.01" step="0.01" required>
                        <small class="field-hint">Enter a total manually when you do not add line items.</small>
                        @error('total_harga')<small class="field-error">{{ $message }}</small>@enderror
                    </label>
                </section>

                <section class="contract-editor-section" id="delivery-payment">
                    <div class="form-section-heading">
                        <span class="form-section-dot dot-orange"></span>
                        <div><h2>Delivery Schedule</h2><p>Specify the delivery date and destination.</p></div>
                    </div>
                    <div class="form-grid">
                        <label class="form-field">
                            <span>First Scheduled Delivery Date</span>
                            <input type="date" name="jadwal_kirim" value="{{ old('jadwal_kirim', $contract->jadwal_kirim?->format('Y-m-d')) }}">
                            @error('jadwal_kirim')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="form-field">
                            <span>Estimated Delivery Time</span>
                            <input type="text" name="delivery_time" value="{{ old('delivery_time', $contract->delivery_time) }}" maxlength="50" placeholder="e.g. 08:00–11:00 WIB">
                            @error('delivery_time')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="form-field form-field-full">
                            <span>Destination / Delivery Address</span>
                            <textarea name="delivery_address" rows="2" maxlength="5000" placeholder="Delivery address">{{ old('delivery_address', $contract->delivery_address) }}</textarea>
                            @error('delivery_address')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="form-field form-field-full">
                            <span>Special Delivery Instructions</span>
                            <textarea name="delivery_notes" rows="2" maxlength="5000" placeholder="Optional instructions for delivery">{{ old('delivery_notes', $contract->delivery_notes) }}</textarea>
                            @error('delivery_notes')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                    </div>
                </section>

                <section class="contract-editor-section" aria-labelledby="payment-terms-heading">
                    <div class="form-section-heading">
                        <span class="form-section-dot dot-purple"></span>
                        <div><h2 id="payment-terms-heading">Payment Terms &amp; Escrow</h2><p>Record the agreed terms. Payments are collected only after contract approval.</p></div>
                    </div>
                    <div class="payment-info-note">Midtrans checkout is available after the contract has been approved. Do not enter bank credentials in this form.</div>
                    <div class="form-grid">
                        <label class="form-field">
                            <span>Payment Schedule</span>
                            <select name="payment_scheme">
                                <option value="full_payment" @selected(old('payment_scheme', $contract->payment_scheme ?? 'full_payment') === 'full_payment')>Full payment</option>
                                <option value="installment" @selected(old('payment_scheme', $contract->payment_scheme) === 'installment')>Installment</option>
                            </select>
                            @error('payment_scheme')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="form-field">
                            <span>Payment Due Date</span>
                            <input type="date" name="payment_due_date" value="{{ old('payment_due_date', $contract->payment_due_date?->format('Y-m-d')) }}">
                            @error('payment_due_date')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="form-field form-field-full">
                            <span>Payment Terms &amp; Conditions</span>
                            <textarea name="syarat_bayar" rows="3" maxlength="10000" placeholder="Describe the payment schedule and conditions.">{{ old('syarat_bayar', $contract->syarat_bayar) }}</textarea>
                            @error('syarat_bayar')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="form-field form-field-full">
                            <span>Penalty Clause</span>
                            <textarea name="penalty_clause" rows="2" maxlength="5000" placeholder="Optional late payment or delivery terms.">{{ old('penalty_clause', $contract->penalty_clause) }}</textarea>
                            @error('penalty_clause')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                    </div>
                </section>

                <section class="contract-editor-section contract-review-section" id="contract-review">
                    <div class="form-section-heading">
                        <span class="form-section-dot"></span>
                        <div><h2>Review Contract</h2><p>Save the draft, then review the generated contract document.</p></div>
                    </div>
                    <p class="review-disclaimer">Saving creates a draft. It does not mean the vendor has approved the agreement or that a payment has been made.</p>
                </section>

                <div class="form-footer contract-form-footer">
                    <a class="secondary-button" href="{{ $contract->exists ? route('contracts.show', $contract) : route('contracts.index') }}">Cancel</a>
                    <button class="secondary-button" type="submit" name="intent" value="draft">Save as Draft</button>
                    <button class="primary-button" type="submit">{{ $contract->exists ? 'Save Changes' : 'Create Contract' }}</button>
                </div>
            </form>
        </div>

        <aside class="contract-summary-column">
            <section class="contract-summary-card">
                <div class="contract-summary-heading"><span><h2>Contract Summary</h2><small>{{ $contract->exists ? $contract->contract_code : 'Draft' }}</small></span><span class="status-badge status-{{ $contract->exists ? $contract->status : 'draft' }}">{{ $contract->exists ? str_replace('_', ' ', ucfirst($contract->status)) : 'Draft' }}</span></div>
                <dl class="contract-summary-details">
                    <div><dt>{{ ucfirst($counterpartyRole) }} Partner</dt><dd data-summary-vendor>{{ $selectedVendor?->business_name ?: $selectedVendor?->user_name ?: 'Select a '. $counterpartyRole }}</dd></div>
                    <div><dt>Agreement Period</dt><dd data-summary-period>{{ $contract->start_date?->format('d M Y') ?? 'Start date' }} – {{ $contract->end_date?->format('d M Y') ?? 'End date' }}</dd></div>
                    <div><dt>Payment Type</dt><dd data-summary-payment>{{ str_replace('_', ' ', ucfirst(old('payment_scheme', $contract->payment_scheme ?? 'full_payment'))) }}</dd></div>
                </dl>
                <div class="contract-summary-total">
                    <small>Total Contract Value</small>
                    <strong data-summary-total>Rp {{ number_format((float) old('total_harga', $contract->total_harga ?? 0), 0, ',', '.') }}</strong>
                </div>
                <p class="contract-summary-disclaimer">This is a draft preview. It is not a signed document.</p>
            </section>
            <section class="contract-help-card">
                <strong>Need help with contract terms?</strong>
                <p>Review all delivery and payment conditions with your business partner before approval.</p>
                <a href="{{ route('contracts.index') }}">Back to My Contracts →</a>
            </section>
        </aside>
    </div>
@endsection
