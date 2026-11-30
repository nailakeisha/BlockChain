@extends('layouts.sepakat')

@section('title', 'Profil Pengguna - SEPAKAT')

@section('content')
    <section class="account-page-heading">
        <div><h1>Profil Pengguna</h1><p>Informasi akun dan peran Anda di dalam SEPAKAT.</p></div>
        <div class="account-heading-actions"><x-button href="{{ route('business.profile') }}" variant="secondary">Profil Usaha</x-button><x-button href="{{ route('profile.edit') }}" variant="primary" class="account-action-button">Ubah Profil Saya</x-button></div>
    </section>

    <section class="user-profile-hero">
        <span class="user-profile-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->user_name, 0, 1)) }}</span>
        <div class="user-profile-hero-copy">
            <h2>{{ $user->user_name }}</h2>
            <p>{{ $user->user_email }}</p>
            <span class="user-profile-business">{{ $user->business_name ?: 'Profil bisnis belum dilengkapi' }}</span>
        </div>
        <div class="profile-identity-summary"><small>PERAN AKUN</small><strong>{{ ucfirst($user->role) }}</strong></div>
    </section>

    <div class="account-page-grid user-profile-grid">
        <section class="account-card">
            <div class="account-card-heading">
                <span class="account-heading-icon">♙</span>
                <div><h2>Informasi Pribadi</h2><p>Data dasar untuk korespondensi akun.</p></div>
                <a class="account-heading-link" href="{{ route('profile.edit') }}">Ubah</a>
            </div>
            <dl class="account-data-grid">
                <div><dt>Nama pengguna</dt><dd>{{ $user->user_name }}</dd></div>
                <div><dt>Email akun</dt><dd>{{ $user->user_email }}</dd></div>
                <div><dt>Peran</dt><dd>{{ ucfirst($user->role) }}</dd></div>
                <div><dt>Bergabung</dt><dd @if($user->created_at) data-format-date="{{ $user->created_at->toIso8601String() }}" data-format-date-kind="timestamp" @endif>{{ $user->created_at?->format('d M Y') ?? 'Tanggal tidak tersedia' }}</dd></div>
            </dl>
            <div class="account-inline-note">Foto profil, nomor telepon, jabatan, dan data perangkat belum tersedia pada struktur database aplikasi.</div>
        </section>

        <aside class="account-card profile-business-card">
            <div class="account-card-heading">
                <span class="account-heading-icon">▣</span>
                <div><h2>Profil Bisnis</h2><p>Informasi badan usaha akun ini.</p></div>
            </div>
            <strong class="profile-business-name">{{ $user->business_name ?: 'Nama usaha belum diisi' }}</strong>
            <span class="profile-business-category">{{ $user->business_category ?: 'Kategori belum diisi' }}</span>
            <x-button href="{{ route('business.profile') }}" variant="ghost">Lihat Profil Usaha →</x-button>
        </aside>
    </div>
@endsection
