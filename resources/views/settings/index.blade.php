@extends('layouts.sepakat')

@section('title', 'Pengaturan - SEPAKAT')

@section('content')
    <section class="account-page-heading">
        <div>
            <h1>Pengaturan</h1>
            <p>Kelola preferensi tampilan dan notifikasi pada browser ini.</p>
        </div>
        <span class="settings-storage-pill">Preferensi disimpan di browser ini</span>
    </section>

    <div class="settings-sections">
        <form class="account-card settings-card" data-settings-preferences="regional" data-settings-user="{{ $user->user_id }}">
            <div class="account-card-heading">
                <span class="account-heading-icon">⚙</span>
                <div>
                    <h2 id="preferences">Preferensi Akun</h2>
                    <p>Pengaturan ini disimpan secara lokal pada browser/perangkat ini.</p>
                </div>
            </div>
            <div class="account-form-grid settings-preference-grid">
                <label class="form-field">
                    <span>Bahasa</span>
                    <input type="hidden" name="language" value="id">
                    <span class="settings-fixed-preference">Bahasa Indonesia</span>
                    <small class="field-hint">Bahasa tampilan menggunakan Bahasa Indonesia.</small>
                </label>
                <label class="form-field">
                    <span>Zona waktu</span>
                    <select name="timezone">
                        <option value="Asia/Jakarta">WIB (UTC+07:00) Jakarta</option>
                        <option value="Asia/Makassar">WITA (UTC+08:00) Makassar</option>
                        <option value="Asia/Jayapura">WIT (UTC+09:00) Jayapura</option>
                    </select>
                </label>
                <label class="form-field">
                    <span>Mata uang</span>
                    <select name="currency">
                        <option value="IDR">IDR (Rupiah)</option>
                        <option value="USD" disabled>USD (belum tersedia: kurs belum dikonfigurasi)</option>
                    </select>
                    <small class="field-hint">Nilai kontrak dan pembayaran tetap dalam IDR sampai kurs USD ditentukan.</small>
                </label>
                <label class="form-field">
                    <span>Format tanggal</span>
                    <input type="hidden" name="date_format" value="DD/MM/YYYY">
                    <span class="settings-fixed-preference">DD/MM/YYYY</span>
                </label>
            </div>
            <div class="account-form-footer settings-form-footer">
                <span class="settings-save-status" data-settings-save-status role="status">Belum ada perubahan.</span>
                <x-button type="submit" variant="primary">Simpan Preferensi</x-button>
            </div>
        </form>

        <form class="account-card settings-card" data-settings-preferences="notifications" data-settings-user="{{ $user->user_id }}">
            <div class="account-card-heading">
                <span class="account-heading-icon">♧</span>
                <div>
                    <h2 id="notifications">Preferensi Notifikasi</h2>
                    <p>Toggle disimpan di browser ini dan belum mengubah pengiriman email server.</p>
                </div>
            </div>
            <div class="settings-toggle-list">
                <label class="settings-toggle-row">
                    <span class="settings-toggle-icon">✉</span>
                    <span class="settings-toggle-copy"><strong>Ringkasan aktivitas</strong><small>Preferensi pengingat aktivitas kontrak.</small></span>
                    <input type="checkbox" name="notify_contracts" checked>
                    <span class="settings-switch" aria-hidden="true"></span>
                </label>
                <label class="settings-toggle-row">
                    <span class="settings-toggle-icon">▤</span>
                    <span class="settings-toggle-copy"><strong>Pembaruan kontrak</strong><small>Preferensi notifikasi perubahan status kontrak.</small></span>
                    <input type="checkbox" name="notify_status" checked>
                    <span class="settings-switch" aria-hidden="true"></span>
                </label>
                <label class="settings-toggle-row">
                    <span class="settings-toggle-icon">✓</span>
                    <span class="settings-toggle-copy"><strong>Status verifikasi</strong><small>Preferensi pengingat status dokumen legal.</small></span>
                    <input type="checkbox" name="notify_verification" checked>
                    <span class="settings-switch" aria-hidden="true"></span>
                </label>
                <label class="settings-toggle-row">
                    <span class="settings-toggle-icon">◷</span>
                    <span class="settings-toggle-copy"><strong>Pengingat jatuh tempo</strong><small>Preferensi pengingat tanggal pembayaran.</small></span>
                    <input type="checkbox" name="notify_due_date" checked>
                    <span class="settings-switch" aria-hidden="true"></span>
                </label>
            </div>
            <div class="account-form-footer settings-form-footer">
                <span class="settings-save-status" data-settings-save-status role="status">Belum ada perubahan.</span>
                <x-button type="submit" variant="primary">Simpan Preferensi</x-button>
            </div>
        </form>

        <section class="account-card settings-card settings-privacy-card">
            <div class="account-card-heading">
                <span class="account-heading-icon">▣</span>
                <div>
                    <h2 id="privacy">Privasi &amp; Data Akun</h2>
                    <p>Informasi tentang data yang tersimpan saat ini.</p>
                </div>
            </div>
            <div class="settings-info-row">
                <span>▤</span>
                <div>
                    <strong>Data profil dan dokumen legal</strong>
                    <small>Data tersimpan pada tabel akun yang digunakan aplikasi. Dokumen NIB diunduh melalui rute privat dan memerlukan login.</small>
                </div>
                <a href="{{ route('business.profile') }}">Lihat Profil Bisnis</a>
            </div>
            <div class="settings-danger-note">
                <strong>Penghapusan akun</strong>
                <p>Penonaktifan akun dan penghapusan data belum tersedia. Hubungi administrator sebelum meminta perubahan permanen pada akun.</p>
            </div>
        </section>
    </div>
@endsection
