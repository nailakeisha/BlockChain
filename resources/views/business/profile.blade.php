@extends('layouts.sepakat')

@section('title', 'Profil Bisnis - SEPAKAT')

@section('content')
    <section class="account-page-heading">
        <div>
            <h1>Profil Bisnis</h1>
            <p>Kelola informasi usaha dan dokumen legal yang tersimpan di akun SEPAKAT Anda.</p>
        </div>
        <a class="primary-button account-action-button" href="{{ route('business.profile.edit') }}">Edit Profil Bisnis</a>
    </section>

    <div class="business-profile-hero">
        <div class="business-monogram" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->business_name ?: $user->user_name, 0, 1)) }}</div>
        <div class="business-hero-copy">
            <div class="business-heading-line">
                <h2>{{ $user->business_name ?: 'Nama usaha belum diisi' }}</h2>
                <span class="status-badge verification-{{ $user->verification_status }}">{{ str_replace('_', ' ', ucfirst($user->verification_status)) }}</span>
            </div>
            <p>{{ $user->business_category ?: 'Kategori usaha belum diisi' }} <span aria-hidden="true">·</span> {{ ucfirst($user->role) }} account</p>
            <small>NIB {{ $user->nib ?: 'belum tersedia' }}</small>
        </div>
        <a class="secondary-button business-hero-link" href="{{ route('verification.show') }}">Lihat Verifikasi</a>
    </div>

    <div class="account-page-grid business-profile-grid">
        <section class="account-card">
            <div class="account-card-heading">
                <span class="account-heading-icon">▦</span>
                <div><h2>Informasi Entitas Bisnis</h2><p>Data usaha yang digunakan pada dokumen kontrak.</p></div>
            </div>
            <dl class="account-data-grid">
                <div><dt>Nama badan usaha</dt><dd>{{ $user->business_name ?: 'Belum diisi' }}</dd></div>
                <div><dt>Kategori usaha</dt><dd>{{ $user->business_category ?: 'Belum diisi' }}</dd></div>
                <div><dt>Nomor Induk Berusaha (NIB)</dt><dd>{{ $user->nib ?: 'Belum diisi' }}</dd></div>
                <div><dt>Penanggung jawab akun</dt><dd>{{ $user->user_name }}</dd></div>
                <div class="account-data-wide"><dt>Alamat usaha</dt><dd>{{ $user->business_address ?: 'Belum diisi' }}</dd></div>
                <div><dt>Email akun</dt><dd>{{ $user->user_email }}</dd></div>
                <div><dt>Peran akun</dt><dd>{{ ucfirst($user->role) }}</dd></div>
            </dl>
            <div class="account-inline-note">Data ini berasal dari profil SEPAKAT. Integrasi OSS atau validasi eksternal tidak tersedia pada aplikasi saat ini.</div>
        </section>

        <aside class="account-card business-document-card">
            <div class="account-card-heading">
                <span class="account-heading-icon icon-blue">▤</span>
                <div><h2>Dokumen Legalitas</h2><p>Dokumen NIB yang tersimpan untuk akun Anda.</p></div>
            </div>
            @if ($documentAvailable)
                <div class="legal-document-row">
                    <span class="legal-document-icon">PDF</span>
                    <span><strong>Dokumen NIB</strong><small>File privat pada penyimpanan aplikasi</small></span>
                </div>
                <a class="secondary-button document-download-button" href="{{ route('business.nib-document') }}">Lihat / Unduh Dokumen</a>
            @else
                <div class="account-empty-document"><strong>Dokumen belum tersedia</strong><span>Tambahkan dokumen NIB melalui edit profil bisnis atau halaman verifikasi.</span></div>
            @endif
            <div class="verification-summary">
                <span class="status-indicator status-indicator-{{ $user->verification_status }}"></span>
                <span><strong>Status verifikasi</strong><small>{{ str_replace('_', ' ', ucfirst($user->verification_status)) }}</small></span>
                <a href="{{ route('verification.show') }}">Detail</a>
            </div>
        </aside>
    </div>

    <section class="account-card account-security-note">
        <span class="account-heading-icon">i</span>
        <div><strong>Data usaha dan akses akun</strong><p>Informasi legal digunakan pada kontrak. Batasi akses perangkat bersama dan jangan mengirim dokumen NIB melalui tautan publik.</p></div>
    </section>
@endsection
