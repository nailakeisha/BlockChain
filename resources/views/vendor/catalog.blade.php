@extends('layouts.sepakat')
@section('title', 'Katalog Produk - SEPAKAT')
@section('content')
<section class="welcome-row"><div><h1>Katalog Produk</h1><p>Kelola produk milik toko Anda.</p></div><button class="primary-button" type="button" onclick="document.getElementById('vendor-product-form').scrollIntoView()">Tambah Produk</button></section>
<section class="activity-card">
    <form class="contracts-toolbar" method="GET"><input type="search" name="q" value="{{ $search }}" placeholder="Cari nama atau SKU"><select name="category"><option value="">Semua kategori</option>@foreach($categories as $item)<option value="{{ $item }}" @selected($category === $item)>{{ $item }}</option>@endforeach</select><select name="status"><option value="">Semua status</option>@foreach(['active','inactive','out_of_stock'] as $item)<option value="{{ $item }}" @selected($status === $item)>{{ str_replace('_',' ',ucfirst($item)) }}</option>@endforeach</select><select name="sort"><option value="name">Nama</option><option value="price_desc" @selected(request('sort')==='price_desc')>Harga tertinggi</option></select><button class="primary-button" type="submit">Filter</button></form>
    <div class="activity-table-wrap"><table class="activity-table"><thead><tr><th>Produk</th><th>SKU</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    @forelse($products as $product)
        <tr><td>{{ $product->name }}<small>{{ $product->description ?: '' }}</small></td><td>{{ $product->sku }}</td><td>{{ $product->category ?: '—' }}</td><td>Rp {{ number_format((float) $product->unit_price, 0, ',', '.') }}</td><td>{{ number_format($product->stock) }}</td><td><span class="status-badge">{{ str_replace('_',' ',ucfirst($product->status)) }}</span></td><td><form method="POST" action="{{ route('vendor.catalog.delete', $product) }}" onsubmit="return confirm('Hapus produk ini?')">@csrf @method('DELETE')<button class="table-action-link" type="submit">Hapus</button></form></td></tr>
    @empty
        <tr><td colspan="7"><div class="empty-state"><strong>Belum ada produk</strong><span>Tambahkan produk pertama Anda menggunakan formulir di bawah.</span></div></td></tr>
    @endforelse
    </tbody></table></div>
</section>
@if($products->hasPages())
<div class="contracts-pagination"><span>Showing {{ $products->firstItem() }}–{{ $products->lastItem() }} of {{ $products->total() }}</span>{{ $products->links() }}</div>
@endif
@foreach($products as $product)
<details class="contract-form-card" style="margin-top:12px">
    <summary style="cursor:pointer;font-weight:700;">Edit {{ $product->name }}</summary>
    <form method="POST" action="{{ route('vendor.catalog.update', $product) }}" class="status-update-form" style="margin-top:16px">
        @csrf @method('PUT')
        <label class="form-field"><span>Nama Produk</span><input name="name" value="{{ $product->name }}" required maxlength="150"></label>
        <label class="form-field"><span>SKU</span><input name="sku" value="{{ $product->sku }}" required maxlength="100"></label>
        <label class="form-field"><span>Kategori</span><input name="category" value="{{ $product->category }}" maxlength="100"></label>
        <label class="form-field"><span>Harga Satuan</span><input name="unit_price" type="number" min="1" step="0.01" value="{{ $product->unit_price }}" required></label>
        <label class="form-field"><span>Stok</span><input name="stock" type="number" min="0" value="{{ $product->stock }}" required></label>
        <label class="form-field"><span>Status</span><select name="status"><option value="active" @selected($product->status==='active')>Aktif</option><option value="inactive" @selected($product->status==='inactive')>Tidak aktif</option></select></label>
        <label class="form-field"><span>Deskripsi</span><textarea name="description" maxlength="5000">{{ $product->description }}</textarea></label>
        <button class="primary-button" type="submit">Simpan Perubahan</button>
    </form>
</details>
@endforeach
<section id="vendor-product-form" class="contract-form-card" style="margin-top:24px"><div class="form-section-heading"><div><h2>Tambah Produk</h2><p>Produk dan stok akan menjadi milik toko Anda sendiri.</p></div></div>
<form method="POST" action="{{ route('vendor.catalog.store') }}" class="status-update-form">@csrf
    <label class="form-field"><span>Nama Produk</span><input name="name" required maxlength="150"></label>
    <label class="form-field"><span>SKU</span><input name="sku" required maxlength="100"></label>
    <label class="form-field"><span>Kategori</span><input name="category" maxlength="100"></label>
    <label class="form-field"><span>Harga Satuan</span><input name="unit_price" type="number" min="1" step="0.01" required></label>
    <label class="form-field"><span>Stok</span><input name="stock" type="number" min="0" required></label>
    <label class="form-field"><span>Status</span><select name="status"><option value="active">Aktif</option><option value="inactive">Tidak aktif</option></select></label>
    <label class="form-field"><span>Deskripsi</span><textarea name="description" maxlength="5000"></textarea></label>
    <button class="primary-button" type="submit">Simpan Produk</button>
</form></section>
@endsection
