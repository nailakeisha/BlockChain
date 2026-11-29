@extends('layouts.sepakat')

@section('title', 'Edit Profil Bisnis - SEPAKAT')

@section('content')
    <section class="account-page-heading">
        <div><h1>Edit Profil Bisnis</h1><p>Perbarui data yang tersimpan untuk kontrak dan verifikasi.</p></div>
    </section>

    <form class="account-card account-edit-form" method="POST" action="{{ route('business.profile.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="account-card-heading">
            <span class="account-heading-icon">▦</span>
            <div><h2>Informasi Usaha</h2><p>Pastikan data legal sesuai dokumen resmi.</p></div>
        </div>
        <div class="account-form-grid">
            <label class="form-field"><span>Nama badan usaha <b>*</b></span><input name="business_name" value="{{ old('business_name', $user->business_name) }}" maxlength="150" required>@error('business_name')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="form-field"><span>Kategori usaha <b>*</b></span><input name="business_category" value="{{ old('business_category', $user->business_category) }}" maxlength="100" required>@error('business_category')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="form-field"><span>Nomor Induk Berusaha (NIB) <b>*</b></span><input name="nib" value="{{ old('nib', trim((string) $user->nib)) }}" inputmode="numeric" pattern="[0-9]{13}" maxlength="13" required>@error('nib')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="form-field"><span>Email akun</span><input value="{{ $user->user_email }}" disabled><small class="field-hint">Ubah email akun melalui halaman Profil Pengguna.</small></label>
            <label class="form-field account-form-wide"><span>Alamat usaha <b>*</b></span><textarea name="business_address" rows="3" maxlength="2000" required>{{ old('business_address', $user->business_address) }}</textarea>@error('business_address')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="form-field account-form-wide"><span>Dokumen NIB baru (opsional)</span><input class="file-input" type="file" name="nib_document" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"><small class="field-hint">PDF, JPG, atau PNG; maksimal 5 MB. Dokumen lama diganti setelah data berhasil disimpan.</small>@error('nib_document')<small class="field-error">{{ $message }}</small>@enderror</label>
        </div>
        @if ($user->verification_status === 'verified')
            <div class="account-warning-note">Perubahan informasi legal atau dokumen akan mengembalikan status verifikasi ke menunggu pemeriksaan.</div>
        @endif
        <div class="account-form-footer"><x-button href="{{ route('business.profile') }}" variant="secondary">Batal</x-button><x-button type="submit" variant="primary">Simpan Profil</x-button></div>
    </form>
@endsection
