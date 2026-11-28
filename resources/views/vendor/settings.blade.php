@extends('layouts.sepakat')
@section('title', 'Pengaturan Toko - SEPAKAT')
@section('content')
<section class="welcome-row"><div><h1>Pengaturan Toko</h1><p>Perbarui informasi toko yang didukung akun Vendor.</p></div></section>
<section class="contract-form-card">
    <form method="POST" action="{{ route('vendor.settings.update') }}" class="status-update-form">@csrf @method('PUT')
        <label class="form-field"><span>Nama Bisnis</span><input name="business_name" value="{{ old('business_name', $vendor->business_name) }}" required maxlength="150"></label>
        <label class="form-field"><span>Kategori Bisnis</span><input name="business_category" value="{{ old('business_category', $vendor->business_category) }}" required maxlength="100"></label>
        <label class="form-field"><span>Alamat Bisnis</span><textarea name="business_address" required maxlength="2000">{{ old('business_address', $vendor->business_address) }}</textarea></label>
        <div class="form-field"><span>NIB</span><strong>{{ $vendor->nib ?: 'Belum tersedia' }}</strong></div>
        <button class="primary-button" type="submit">Simpan Pengaturan</button>
    </form>
</section>
@endsection
