@extends('layouts.app')
@section('content')
<div class="flex items-center gap-3 mb-lg">
    <a href="{{ route('products.index') }}" class="p-2 hover:bg-surface-container rounded-full text-on-surface-variant"><span class="material-symbols-outlined">arrow_back</span></a>
    <h1 class="text-headline-lg font-bold">Kategori</h1>
</div>

<div class="max-w-xl space-y-lg">
    <div class="bg-white rounded-2xl card-shadow border border-outline-variant/30 p-lg">
        @if ($errors->any())
            <div class="mb-md rounded-lg bg-error-container text-on-error-container px-4 py-2 text-body-sm">
                <ul class="list-disc list-inside">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif
        <form method="POST" action="{{ route('categories.store') }}" class="flex gap-2">
            @csrf
            <input name="name" value="{{ old('name') }}" required placeholder="Nama kategori"
                   class="flex-1 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2.5 focus:border-primary focus:ring-2 focus:ring-primary/30 outline-none">
            <button class="bg-primary text-on-primary rounded-lg px-4 py-2.5 text-label-md font-semibold">Tambah</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl card-shadow border border-outline-variant/30 divide-y divide-outline-variant/20">
        @forelse ($categories as $c)
            <div class="flex items-center justify-between gap-3 px-lg py-3">
                <form method="POST" action="{{ route('categories.update', $c->id) }}" class="flex gap-2 flex-1">
                    @csrf @method('PUT')
                    <input name="name" value="{{ $c->name }}" class="flex-1 rounded-lg border border-outline-variant/60 bg-surface-container-low px-2 py-1 text-body-sm">
                    <button class="text-on-surface-variant font-semibold text-body-sm hover:text-primary">Simpan</button>
                </form>
                <span class="text-[11px] text-on-surface-variant">{{ $c->products_count }} produk</span>
                <form method="POST" action="{{ route('categories.destroy', $c->id) }}" onsubmit="return confirm('Hapus kategori ini?')">
                    @csrf @method('DELETE')
                    <button class="text-error font-semibold text-body-sm">Hapus</button>
                </form>
            </div>
        @empty
            <p class="text-body-sm text-on-surface-variant px-lg py-6 text-center">Belum ada kategori.</p>
        @endforelse
    </div>
</div>
@endsection
