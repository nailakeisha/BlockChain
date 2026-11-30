@extends('layouts.sepakat')

@section('title', 'Profil Bisnis - SEPAKAT')

@section('content')
    <section class="account-page-heading">
        <div>
            <h1>Profil Bisnis</h1>
            <p>Kelola informasi usaha yang tersimpan di akun SEPAKAT Anda.</p>
        </div>
        <x-button href="{{ route('business.profile.edit') }}" variant="primary" class="account-action-button">Ubah Profil Usaha</x-button>
    </section>

    <div class="business-profile-hero">
        <div class="business-monogram" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->business_name ?: $user->user_name, 0, 1)) }}</div>
        <div class="business-hero-copy">
            <div class="business-heading-line">
                <h2>{{ $user->business_name ?: 'Nama usaha belum diisi' }}</h2>
            </div>
            <p>{{ $user->business_category ?: 'Kategori usaha belum diisi' }} <span aria-hidden="true">·</span> {{ ucfirst($user->role) }}</p>
        </div>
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
                <div><dt>Penanggung jawab akun</dt><dd>{{ $user->user_name }}</dd></div>
                <div class="account-data-wide"><dt>Alamat usaha</dt><dd>{{ $user->business_address ?: 'Belum diisi' }}</dd></div>
                <div><dt>Email akun</dt><dd>{{ $user->user_email }}</dd></div>
                <div><dt>Peran akun</dt><dd>{{ ucfirst($user->role) }}</dd></div>
            </dl>
            <div class="account-inline-note">Data ini berasal dari profil SEPAKAT.</div>
        </section>
    </div>

    <section class="account-card account-security-note">
        <span class="account-heading-icon">i</span>
        <div><strong>Data usaha dan akses akun</strong><p>Informasi usaha digunakan pada kontrak. Batasi akses perangkat bersama.</p></div>
    </section>
@endsection
