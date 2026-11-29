@extends('layouts.sepakat')

@section('title', 'Verifikasi Akun - SEPAKAT')

@section('content')
    <section class="account-page-heading verification-heading">
        <div><h1>Verifikasi Identitas Bisnis</h1><p>Periksa data usaha dan kirim dokumen NIB untuk proses pemeriksaan.</p></div>
        <span class="verification-source-pill">Pemeriksaan dokumen</span>
    </section>

    <div class="verification-summary-grid">
        <section class="account-card verification-state-card">
            <div class="verification-state-top">
                <span class="verification-large-icon">✓</span>
                <div><small>STATUS SAAT INI</small><h2>{{ str_replace('_', ' ', ucfirst($user->verification_status)) }}</h2></div>
            </div>
            @if ($user->verification_status === 'verified')
                <p>Dokumen untuk akun ini sudah berstatus terverifikasi. Jika data legal berubah, perbarui profil bisnis untuk meminta pemeriksaan ulang.</p>
            @else
                <p>Dokumen yang dikirim akan tercatat dengan status menunggu. Aplikasi belum terhubung ke OSS atau layanan pemeriksaan eksternal.</p>
            @endif
            <div class="verification-assurances">
                <span><b>✓</b> Dokumen disimpan privat pada server aplikasi</span>
                <span><b>✓</b> Status tidak dapat disetujui oleh pengguna</span>
                <span><b>i</b> Pemeriksaan manual belum tersedia di aplikasi</span>
            </div>
        </section>
        <aside class="account-card verification-business-summary">
            <small>DATA USAHA</small>
            <strong>{{ $user->business_name ?: 'Nama usaha belum diisi' }}</strong>
            <span>{{ $user->nib ? 'NIB '.$user->nib : 'NIB belum diisi' }}</span>
            <span>{{ $user->business_category ?: 'Kategori belum diisi' }}</span>
            <a href="{{ route('business.profile.edit') }}">Perbarui Profil Bisnis →</a>
        </aside>
    </div>

    <div class="verification-steps" aria-label="Tahapan verifikasi">
        <div class="verification-step {{ filled($user->business_name) && filled($user->nib) ? 'is-complete' : '' }}"><span>1</span><div><small>LANGKAH 1</small><strong>Data Profil Bisnis</strong></div></div>
        <div class="verification-step {{ $documentAvailable ? 'is-complete' : 'is-current' }}"><span>2</span><div><small>LANGKAH 2</small><strong>Dokumen Legalitas NIB</strong></div></div>
        <div class="verification-step {{ $user->verification_status === 'verified' ? 'is-complete' : '' }}"><span>3</span><div><small>LANGKAH 3</small><strong>Pemeriksaan Dokumen</strong></div></div>
    </div>

    <div class="account-page-grid verification-content-grid">
        <section class="account-card verification-data-card">
            <div class="account-card-heading">
                <span class="account-heading-icon">▦</span>
                <div><h2>Data Entitas Perusahaan</h2><p>Data yang tersimpan pada profil bisnis.</p></div>
            </div>
            <dl class="account-data-grid verification-data-list">
                <div class="account-data-wide"><dt>Nama badan usaha</dt><dd>{{ $user->business_name ?: 'Belum diisi' }}</dd></div>
                <div><dt>Nomor Induk Berusaha (NIB)</dt><dd>{{ $user->nib ?: 'Belum diisi' }}</dd></div>
                <div><dt>Kategori usaha</dt><dd>{{ $user->business_category ?: 'Belum diisi' }}</dd></div>
                <div class="account-data-wide"><dt>Alamat usaha</dt><dd>{{ $user->business_address ?: 'Belum diisi' }}</dd></div>
                <div><dt>Email akun</dt><dd>{{ $user->user_email }}</dd></div>
                <div><dt>Dokumen tersimpan</dt><dd>{{ $documentAvailable ? 'Tersedia' : 'Belum tersedia' }}</dd></div>
            </dl>
            <a class="secondary-button" href="{{ route('business.profile.edit') }}">Edit Data Bisnis</a>
        </section>

        <section class="account-card verification-upload-card">
            <div class="account-card-heading">
                <span class="account-heading-icon icon-blue">⇧</span>
                <div><h2>Dokumen Legalitas</h2><p>Unggah dokumen NIB PDF, JPG, atau PNG (maks. 5 MB).</p></div>
            </div>
            @if ($documentAvailable)
                <a class="legal-document-row verification-current-file" href="{{ route('business.nib-document') }}">
                    <span class="legal-document-icon">NIB</span>
                    <span><strong>Dokumen NIB tersimpan</strong><small>Lihat atau unduh dokumen saat ini</small></span>
                    <span aria-hidden="true">↗</span>
                </a>
            @endif

            @if ($canSubmit)
                <form class="verification-upload-form" method="POST" action="{{ route('verification.submit') }}" enctype="multipart/form-data">
                    @csrf
                    <label class="verification-dropzone">
                        <span class="verification-upload-icon">⇧</span>
                        <strong>Pilih dokumen NIB</strong>
                        <small>Format PDF, JPG, atau PNG · Maksimal 5 MB</small>
                        <input type="file" name="nib_document" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                    </label>
                    @error('nib_document')<small class="field-error">{{ $message }}</small>@enderror
                    <label class="verification-declaration"><input type="checkbox" name="verification_declaration" value="1" required><span>Saya menyatakan dokumen yang diunggah benar dan sesuai dengan data usaha.</span></label>
                    @error('verification_declaration')<small class="field-error">{{ $message }}</small>@enderror
                    <x-button type="submit" variant="primary" class="verification-submit-button">Kirim untuk Pemeriksaan</x-button>
                </form>
            @else
                <div class="verification-approved-note">Status akun ini terverifikasi. Pengiriman ulang dinonaktifkan kecuali data legal bisnis diperbarui.</div>
            @endif
        </section>
    </div>

    <section class="verification-process-note">
        <strong>Tentang proses verifikasi</strong>
        <p>Pengiriman dokumen hanya memperbarui dokumen dan status menjadi menunggu. Keputusan verifikasi harus dilakukan melalui proses pemeriksaan terpisah; persetujuan otomatis, integrasi OSS, layanan KYC, dan blockchain belum tersedia.</p>
    </section>
@endsection
