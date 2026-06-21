@extends('layouts.app')
@section('content')
@php $editing = (bool) $product->id; @endphp
<div class="flex items-center gap-3 mb-lg">
    <a href="{{ route('products.index') }}" class="p-2 hover:bg-surface-container rounded-full text-on-surface-variant"><span class="material-symbols-outlined">arrow_back</span></a>
    <h1 class="text-headline-lg font-bold">{{ $editing ? 'Edit Produk' : 'Tambah Produk' }}</h1>
</div>

<div class="bg-white rounded-2xl card-shadow border border-outline-variant/30 p-lg max-w-2xl">
    @if ($errors->any())
        <div class="mb-md rounded-lg bg-error-container text-on-error-container px-4 py-2 text-body-sm">
            <ul class="list-disc list-inside">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ $editing ? route('products.update', $product->id) : route('products.store') }}" enctype="multipart/form-data" class="space-y-md">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div>
            <label class="text-label-md font-semibold">Foto produk</label>
            @if ($product->imageUrl())
                <img src="{{ $product->imageUrl() }}" alt="foto" class="my-2 rounded-xl border max-h-40">
                <label class="flex items-center gap-2 text-body-sm text-on-surface-variant mb-2"><input type="checkbox" name="remove_image" value="1" class="rounded"> Hapus foto saat ini</label>
            @endif
            <input type="file" name="image" accept="image/*"
                   class="w-full mt-1 text-body-sm file:mr-2 file:rounded-lg file:border-0 file:bg-surface-container-high file:px-3 file:py-1.5 file:text-on-surface-variant">
        </div>
        <div>
            <label class="text-label-md font-semibold">Nama produk</label>
            <input name="nama_produk" value="{{ old('nama_produk', $product->nama_produk) }}" required
                   class="w-full mt-1 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2.5 focus:border-primary focus:ring-2 focus:ring-primary/30 outline-none">
        </div>
        <div>
            <label class="text-label-md font-semibold">Kategori</label>
            <select name="category_id" class="w-full mt-1 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2.5">
                <option value="">— tanpa kategori —</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="grid grid-cols-2 gap-md">
            <div>
                <label class="text-label-md font-semibold">Harga (Rp)</label>
                <input name="harga" type="number" min="0" value="{{ old('harga', $product->harga ?? 0) }}" required
                       class="w-full mt-1 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2.5">
            </div>
            <div>
                <label class="text-label-md font-semibold">Qty</label>
                <input name="qty" type="number" min="0" value="{{ old('qty', $product->qty ?? 0) }}" required
                       class="w-full mt-1 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2.5">
            </div>
        </div>
        <div>
            <label class="text-label-md font-semibold">Keterangan</label>
            <textarea name="keterangan" rows="3" class="w-full mt-1 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2.5">{{ old('keterangan', $product->keterangan) }}</textarea>
        </div>
        <button class="bg-primary text-on-primary rounded-lg px-5 py-2.5 font-semibold">{{ $editing ? 'Simpan' : 'Tambah' }}</button>
    </form>
</div>
@endsection
