@extends('layouts.sepakat')

@section('title', ($contract->exists ? 'Ubah Kontrak' : 'Buat Kontrak').' - SEPAKAT')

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
            <span>Kembali ke {{ $contract->exists ? 'Rincian Kontrak' : 'Kontrak Saya' }}</span>
        </a>
        <span aria-hidden="true">/</span>
        <span>{{ $contract->exists ? 'Ubah Kontrak' : 'Kontrak Baru' }}</span>
    </nav>

    <section class="welcome-row contract-form-heading">
        <div>
            <div class="contract-title-line">
                <h1>{{ $contract->exists ? 'Ubah Kontrak' : 'Buat Kontrak Baru' }}</h1>
                @if ($contract->exists)
                    <x-status-badge :status="$contract->display_status" />
                @else
                    <x-status-badge status="draft" />
                @endif
            </div>
            <template data-contract-item-template>
                <div class="contract-item-row" data-contract-item>
                    <label class="form-field item-name-field"><span>Nama Produk</span><input type="text" name="items[__INDEX__][name]" maxlength="150" placeholder="Produk atau layanan"></label>
                    <label class="form-field item-unit-field"><span>Satuan</span><input type="text" name="items[__INDEX__][unit]" maxlength="30" placeholder="buah"></label>
                    <label class="form-field item-quantity-field"><span>Jumlah</span><input type="number" name="items[__INDEX__][quantity]" data-item-quantity min="0.01" step="0.01" placeholder="1"></label>
                    <label class="form-field item-price-field"><span>Harga Satuan (Rp)</span><input type="number" name="items[__INDEX__][unit_price]" data-item-price min="0.01" step="0.01" placeholder="0"></label>
                    <x-button type="button" variant="danger" size="sm" class="item-remove-button" aria-label="Hapus produk">×</x-button>
                </div>
            </template>
            <p>{{ $contract->exists ? 'Perbarui rincian dan ketentuan perjanjian.' : 'Buat perjanjian bisnis dengan Vendor terdaftar.' }}</p>
        </div>
        <span class="contract-security-note"><span aria-hidden="true">●</span> Pastikan rincian perjanjian sudah benar</span>
    </section>

    <nav class="contract-steps" aria-label="Bagian formulir kontrak">
        <a class="contract-step is-active" href="#contract-information"><span>1</span><span><small>LANGKAH 1</small>Informasi Kontrak</span></a>
        <a class="contract-step" href="#product-details"><span>2</span><span><small>LANGKAH 2</small>Rincian Produk</span></a>
        <a class="contract-step" href="#delivery-payment"><span>3</span><span><small>LANGKAH 3</small>Pengiriman &amp; Pembayaran</span></a>
        <a class="contract-step" href="#contract-review"><span>4</span><span><small>LANGKAH 4</small>Tinjau Kontrak</span></a>
    </nav>

    <div class="contract-workspace">
        <div class="contract-main-column">
            <form class="contract-form-card contract-editor" method="POST" action="{{ $contract->exists ? route('contracts.update', $contract) : route('contracts.store') }}">
                @csrf
                @if ($contract->exists) @method('PUT') @endif

                <section class="contract-editor-section" id="contract-information">
                    <div class="form-section-heading">
                        <span class="form-section-dot"></span>
                        <div><h2>Informasi Kontrak</h2><p>Masukkan informasi dasar perjanjian ini.</p></div>
                    </div>
                    <div class="form-grid">
                        <label class="form-field form-field-full">
                            <span>Nama Kontrak <b>*</b></span>
                            <input type="text" name="contract_name" value="{{ old('contract_name', $contract->contract_name) }}" required maxlength="150" autocomplete="off" placeholder="Contoh: Perjanjian Pasokan Biji Kopi">
                            @error('contract_name')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="form-field">
                            <span>Templat Kontrak</span>
                            <input type="text" name="contract_template" value="{{ old('contract_template', $contract->contract_template ?? 'Perjanjian Pasokan Barang') }}" maxlength="100" placeholder="Contoh: Perjanjian Pasokan Barang">
                            @error('contract_template')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="form-field">
                            <span>{{ ucfirst($counterpartyRole) }} <b>*</b></span>
                            <select name="counterparty_id" required data-contract-vendor>
                                <option value="">Pilih {{ $counterpartyRole === 'vendor' ? 'Vendor' : 'Klien' }}</option>
                                @foreach ($counterparties as $counterparty)
                                    <option value="{{ $counterparty->user_id }}" @selected((string) $selectedVendorId === (string) $counterparty->user_id)>
                                        {{ $counterparty->business_name ?: $counterparty->user_name }}
                                    </option>
                                @endforeach
                            </select>
                            @if ($counterparties->isEmpty())
                                <small class="field-hint">Belum ada akun {{ $counterpartyRole === 'vendor' ? 'Vendor' : 'Klien' }}. Tambahkan Vendor melalui Direktori Vendor.</small>
                            @endif
                            @error('counterparty_id')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="form-field">
                            <span>Kode Kontrak</span>
                            <input type="text" value="{{ $contract->exists ? $contract->contract_code : 'Dibuat setelah disimpan' }}" disabled>
                            <small class="field-hint">Kode dibuat otomatis saat kontrak disimpan.</small>
                        </label>
                        <label class="form-field">
                            <span>Tanggal Mulai Kontrak</span>
                            <input type="date" name="start_date" value="{{ old('start_date', $contract->start_date?->format('Y-m-d')) }}">
                            @error('start_date')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="form-field">
                            <span>Tanggal Berakhir Kontrak</span>
                            <input type="date" name="end_date" value="{{ old('end_date', $contract->end_date?->format('Y-m-d')) }}">
                            @error('end_date')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="form-field form-field-full">
                            <span>Ruang Lingkup &amp; Deskripsi Kontrak</span>
                            <textarea name="description" rows="3" maxlength="10000" placeholder="Jelaskan perjanjian serta barang atau jasa yang dicakup.">{{ old('description', $contract->description) }}</textarea>
                            @error('description')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                    </div>
                </section>

                <section class="contract-editor-section" aria-labelledby="business-information-heading">
                    <div class="form-section-heading">
                        <span class="form-section-dot dot-green"></span>
                        <div><h2 id="business-information-heading">Informasi Usaha</h2><p>Rincian ditampilkan dari akun yang terdaftar.</p></div>
                    </div>
                    <dl class="business-info-grid">
                        <div><dt>Nama Usaha</dt><dd>{{ auth()->user()->business_name ?: auth()->user()->user_name }}</dd></div>
                        <div class="business-info-wide"><dt>Alamat Terdaftar</dt><dd>{{ auth()->user()->business_address ?: 'Belum diisi' }}</dd></div>
                    </dl>
                </section>

                <section class="contract-editor-section" id="product-details">
                    <div class="form-section-heading form-section-heading-row">
                        <div class="form-section-title">
                            <span class="form-section-dot dot-purple"></span>
                            <div><h2>Rincian Produk</h2><p>Tambahkan produk dalam perjanjian ini. Total dihitung dari setiap produk.</p></div>
                        </div>
                        <x-button type="button" variant="secondary" size="sm" data-add-contract-item>+ Tambah Produk</x-button>
                    </div>
                    <div class="contract-items" data-contract-items>
                        @foreach ($itemRows as $itemIndex => $item)
                            <div class="contract-item-row" data-contract-item>
                                <label class="form-field item-name-field">
                                    <span>Nama Produk</span>
                                    <input type="text" name="items[{{ $itemIndex }}][name]" value="{{ is_array($item) ? ($item['name'] ?? '') : '' }}" maxlength="150" placeholder="Produk atau layanan">
                                    @if ($errors->first("items.$itemIndex.name"))<small class="field-error">{{ $errors->first("items.$itemIndex.name") }}</small>@endif
                                </label>
                                <label class="form-field item-unit-field">
                                    <span>Satuan</span>
                                    <input type="text" name="items[{{ $itemIndex }}][unit]" value="{{ is_array($item) ? ($item['unit'] ?? '') : '' }}" maxlength="30" placeholder="buah">
                                </label>
                                <label class="form-field item-quantity-field">
                                    <span>Jumlah</span>
                                    <input type="number" name="items[{{ $itemIndex }}][quantity]" data-item-quantity value="{{ is_array($item) ? ($item['quantity'] ?? '') : '' }}" min="0.01" step="0.01" placeholder="1">
                                    @if ($errors->first("items.$itemIndex.quantity"))<small class="field-error">{{ $errors->first("items.$itemIndex.quantity") }}</small>@endif
                                </label>
                                <label class="form-field item-price-field">
                                    <span>Harga Satuan (Rp)</span>
                                    <input type="number" name="items[{{ $itemIndex }}][unit_price]" data-item-price value="{{ is_array($item) ? ($item['unit_price'] ?? '') : '' }}" min="0.01" step="0.01" placeholder="0">
                                    @if ($errors->first("items.$itemIndex.unit_price"))<small class="field-error">{{ $errors->first("items.$itemIndex.unit_price") }}</small>@endif
                                </label>
                                <x-button type="button" variant="danger" size="sm" class="item-remove-button" aria-label="Hapus produk">×</x-button>
                            </div>
                        @endforeach
                    </div>
                    @error('items')<small class="field-error">{{ $message }}</small>@enderror
                    <label class="form-field contract-total-field">
                        <span>Total Nilai Kontrak (Rp) <b>*</b></span>
                        <input id="contract-total" data-contract-total type="number" name="total_harga" value="{{ old('total_harga', $contract->total_harga ?? '') }}" min="0.01" step="0.01" required>
                        <small class="field-hint">Masukkan total secara manual jika tidak menambahkan rincian produk.</small>
                        @error('total_harga')<small class="field-error">{{ $message }}</small>@enderror
                    </label>
                </section>

                <section class="contract-editor-section" id="delivery-payment">
                    <div class="form-section-heading">
                        <span class="form-section-dot dot-orange"></span>
                        <div><h2>Jadwal Pengiriman</h2><p>Tentukan tanggal dan tujuan pengiriman.</p></div>
                    </div>
                    <div class="form-grid">
                        <label class="form-field">
                            <span>Tanggal Pengiriman Pertama</span>
                            <input type="date" name="jadwal_kirim" value="{{ old('jadwal_kirim', $contract->jadwal_kirim?->format('Y-m-d')) }}">
                            @error('jadwal_kirim')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="form-field">
                            <span>Perkiraan Waktu Pengiriman</span>
                            <input type="text" name="delivery_time" value="{{ old('delivery_time', $contract->delivery_time) }}" maxlength="50" placeholder="Contoh: 08.00–11.00 WIB">
                            @error('delivery_time')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="form-field form-field-full">
                            <span>Tujuan / Alamat Pengiriman</span>
                            <textarea name="delivery_address" rows="2" maxlength="5000" placeholder="Alamat pengiriman">{{ old('delivery_address', $contract->delivery_address) }}</textarea>
                            @error('delivery_address')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="form-field form-field-full">
                            <span>Instruksi Khusus Pengiriman</span>
                            <textarea name="delivery_notes" rows="2" maxlength="5000" placeholder="Instruksi pengiriman tambahan (opsional)">{{ old('delivery_notes', $contract->delivery_notes) }}</textarea>
                            @error('delivery_notes')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                    </div>
                </section>

                <section class="contract-editor-section" aria-labelledby="payment-terms-heading">
                    <div class="form-section-heading">
                        <span class="form-section-dot dot-purple"></span>
                        <div><h2 id="payment-terms-heading">Syarat Pembayaran</h2><p>Catat ketentuan yang disepakati. Pembayaran dilakukan setelah kontrak disetujui.</p></div>
                    </div>
                    <div class="payment-info-note">Pembayaran melalui Midtrans tersedia setelah kontrak disetujui. Jangan masukkan data rekening pada formulir ini.</div>
                    <div class="form-grid">
                        <label class="form-field">
                            <span>Skema Pembayaran</span>
                            <select name="payment_scheme">
                                <option value="full_payment" @selected(old('payment_scheme', $contract->payment_scheme ?? 'full_payment') === 'full_payment')>Pembayaran Penuh</option>
                                <option value="installment" @selected(old('payment_scheme', $contract->payment_scheme) === 'installment')>Cicilan</option>
                            </select>
                            @error('payment_scheme')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="form-field">
                            <span>Batas Pembayaran</span>
                            <input type="date" name="payment_due_date" value="{{ old('payment_due_date', $contract->payment_due_date?->format('Y-m-d')) }}">
                            @error('payment_due_date')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="form-field form-field-full">
                            <span>Ketentuan Pembayaran</span>
                            <textarea name="syarat_bayar" rows="3" maxlength="10000" placeholder="Jelaskan jadwal dan ketentuan pembayaran.">{{ old('syarat_bayar', $contract->syarat_bayar) }}</textarea>
                            @error('syarat_bayar')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="form-field form-field-full">
                            <span>Klausul Penalti</span>
                            <textarea name="penalty_clause" rows="2" maxlength="5000" placeholder="Ketentuan keterlambatan pembayaran atau pengiriman (opsional).">{{ old('penalty_clause', $contract->penalty_clause) }}</textarea>
                            @error('penalty_clause')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                    </div>
                </section>

                <section class="contract-editor-section contract-review-section" id="contract-review">
                    <div class="form-section-heading">
                        <span class="form-section-dot"></span>
                        <div><h2>Langkah Berikutnya</h2><p>
                            @if(auth()->user()->role === 'client' && !$contract->exists)
                                Ajukan kontrak kepada Vendor. Pembayaran baru tersedia setelah Vendor menyetujui kontrak.
                            @else
                                Periksa kembali informasi sebelum menyimpan kontrak.
                            @endif
                        </p></div>
                    </div>
                    <p class="review-disclaimer">
                        @if(auth()->user()->role === 'client' && !$contract->exists)
                            Kontrak akan berstatus menunggu peninjauan Vendor dan belum dapat dibayar.
                        @else
                            Menyimpan draf tidak berarti kontrak telah disetujui atau dibayar.
                        @endif
                    </p>
                </section>

                <div class="form-footer contract-form-footer">
                    <x-button href="{{ $contract->exists ? route('contracts.show', $contract) : route('contracts.index') }}" variant="secondary">Batal</x-button>
                    <x-button variant="secondary" type="submit" name="intent" value="draft">Simpan sebagai Draf</x-button>
                    <x-button variant="primary" type="submit">
                        {{ $contract->exists ? 'Simpan Perubahan' : (auth()->user()->role === 'client' ? 'Ajukan Kontrak' : 'Buat Kontrak') }}
                    </x-button>
                </div>
            </form>
        </div>
    </div>
@endsection
