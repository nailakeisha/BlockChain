@extends('layouts.sepakat')

@section('title', 'Ubah Profil Pengguna - SEPAKAT')

@section('content')
    <section class="account-page-heading"><div><h1>Ubah Profil Pengguna</h1><p>Perbarui nama dan email akun Anda.</p></div></section>

    <form class="account-card account-edit-form narrow-account-form" method="POST" action="{{ route('profile.update') }}">
        @csrf
        @method('PUT')
        <div class="account-card-heading">
            <span class="account-heading-icon">♙</span>
            <div><h2>Informasi Akun</h2><p>Perubahan email akan digunakan untuk login berikutnya.</p></div>
        </div>
        <div class="account-form-grid">
            <label class="form-field account-form-wide"><span>Nama pengguna <b>*</b></span><input name="user_name" value="{{ old('user_name', $user->user_name) }}" maxlength="100" autocomplete="name" required>@error('user_name')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="form-field account-form-wide"><span>Email akun <b>*</b></span><input type="email" name="user_email" value="{{ old('user_email', $user->user_email) }}" maxlength="255" autocomplete="email" required>@error('user_email')<small class="field-error">{{ $message }}</small>@enderror</label>
        </div>
        <div class="account-form-footer"><x-button href="{{ route('profile.show') }}" variant="secondary">Batal</x-button><x-button type="submit" variant="primary">Simpan Profil</x-button></div>
    </form>
@endsection
