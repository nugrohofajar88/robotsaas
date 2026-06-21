@extends('layouts.app')
@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-semibold">Kategori</h1>
    <a href="{{ route('dashboard') }}" class="text-sm text-slate-600 underline">← Dashboard</a>
</div>

<div class="bg-white rounded-xl shadow p-6 mb-6">
    @if ($errors->any())
        <div class="mb-4 rounded bg-red-100 text-red-700 px-4 py-2 text-sm">
            <ul class="list-disc list-inside">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
    <form method="POST" action="{{ route('categories.store') }}" class="flex gap-2">
        @csrf
        <input name="name" value="{{ old('name') }}" required placeholder="Nama kategori"
               class="flex-1 rounded border-slate-300 border px-3 py-2">
        <button class="bg-slate-900 text-white rounded px-4 py-2 text-sm font-medium">Tambah</button>
    </form>
</div>

<div class="bg-white rounded-xl shadow divide-y divide-slate-100">
    @forelse ($categories as $c)
        <div class="flex items-center justify-between px-5 py-3 gap-3">
            <form method="POST" action="{{ route('categories.update', $c->id) }}" class="flex gap-2 flex-1">
                @csrf @method('PUT')
                <input name="name" value="{{ $c->name }}" class="flex-1 rounded border-slate-200 border px-2 py-1 text-sm">
                <button class="text-sm text-slate-600 underline">Simpan</button>
            </form>
            <span class="text-xs text-slate-400">{{ $c->products_count }} produk</span>
            <form method="POST" action="{{ route('categories.destroy', $c->id) }}"
                  onsubmit="return confirm('Hapus kategori ini?')">
                @csrf @method('DELETE')
                <button class="text-sm text-red-600 underline">Hapus</button>
            </form>
        </div>
    @empty
        <p class="text-sm text-slate-500 px-5 py-6">Belum ada kategori.</p>
    @endforelse
</div>
@endsection
