@extends('layouts.app')
@section('content')
@php $editing = (bool) $product->id; @endphp
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-semibold">{{ $editing ? 'Edit Produk' : 'Tambah Produk' }}</h1>
    <a href="{{ route('products.index') }}" class="text-sm text-slate-600 underline">← Produk</a>
</div>

<div class="bg-white rounded-xl shadow p-6 max-w-lg">
    @if ($errors->any())
        <div class="mb-4 rounded bg-red-100 text-red-700 px-4 py-2 text-sm">
            <ul class="list-disc list-inside">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ $editing ? route('products.update', $product->id) : route('products.store') }}"
          enctype="multipart/form-data" class="space-y-4">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div>
            <label class="block text-sm mb-1">Foto produk</label>
            @if ($product->imageUrl())
                <img src="{{ $product->imageUrl() }}" alt="foto" class="mb-2 rounded-lg border max-h-40">
                <label class="flex items-center gap-2 text-xs text-slate-500 mb-2">
                    <input type="checkbox" name="remove_image" value="1"> Hapus foto saat ini
                </label>
            @endif
            <input type="file" name="image" accept="image/*"
                   class="w-full rounded border-slate-300 border px-3 py-2 text-sm">
            <p class="text-xs text-slate-400 mt-1">JPG/PNG/WebP, maks 8MB. Opsional.</p>
        </div>

        <div>
            <label class="block text-sm mb-1">Nama produk</label>
            <input name="nama_produk" value="{{ old('nama_produk', $product->nama_produk) }}" required
                   class="w-full rounded border-slate-300 border px-3 py-2">
        </div>
        <div>
            <label class="block text-sm mb-1">Kategori</label>
            <select name="category_id" class="w-full rounded border-slate-300 border px-3 py-2">
                <option value="">— tanpa kategori —</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm mb-1">Harga (Rp)</label>
                <input name="harga" type="number" min="0" value="{{ old('harga', $product->harga ?? 0) }}" required
                       class="w-full rounded border-slate-300 border px-3 py-2">
            </div>
            <div>
                <label class="block text-sm mb-1">Qty</label>
                <input name="qty" type="number" min="0" value="{{ old('qty', $product->qty ?? 0) }}" required
                       class="w-full rounded border-slate-300 border px-3 py-2">
            </div>
        </div>
        <div>
            <label class="block text-sm mb-1">Keterangan</label>
            <textarea name="keterangan" rows="3"
                      class="w-full rounded border-slate-300 border px-3 py-2">{{ old('keterangan', $product->keterangan) }}</textarea>
        </div>
        <button class="bg-slate-900 text-white rounded px-4 py-2 font-medium">{{ $editing ? 'Simpan' : 'Tambah' }}</button>
    </form>
</div>
@endsection
