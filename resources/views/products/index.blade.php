@extends('layouts.app')
@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-semibold">Produk</h1>
    <div class="flex gap-3 items-center">
        <a href="{{ route('categories.index') }}" class="text-sm text-slate-600 underline">Kategori</a>
        <a href="{{ route('products.create') }}" class="bg-slate-900 text-white rounded px-4 py-2 text-sm">+ Produk</a>
    </div>
</div>

<div class="bg-white rounded-xl shadow overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-slate-500 text-left">
            <tr>
                <th class="px-4 py-2">Nama</th>
                <th class="px-4 py-2">Kategori</th>
                <th class="px-4 py-2 text-right">Harga</th>
                <th class="px-4 py-2 text-right">Qty</th>
                <th class="px-4 py-2"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($products as $p)
                <tr>
                    <td class="px-4 py-2">
                        <div class="flex items-center gap-3">
                            @if ($p->imageUrl())
                                <img src="{{ $p->imageUrl() }}" alt="" class="w-10 h-10 rounded object-cover border">
                            @else
                                <div class="w-10 h-10 rounded bg-slate-100 border flex items-center justify-center text-slate-300 text-xs">—</div>
                            @endif
                            <div>
                                <div class="font-medium">{{ $p->nama_produk }}</div>
                                @if ($p->keterangan)
                                    <div class="text-xs text-slate-400">{{ \Illuminate\Support\Str::limit($p->keterangan, 60) }}</div>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-2 text-slate-500">{{ $p->category->name ?? '—' }}</td>
                    <td class="px-4 py-2 text-right">Rp {{ number_format($p->harga, 0, ',', '.') }}</td>
                    <td class="px-4 py-2 text-right">{{ $p->qty }}</td>
                    <td class="px-4 py-2 text-right whitespace-nowrap">
                        <a href="{{ route('products.edit', $p->id) }}" class="text-slate-600 underline">Edit</a>
                        <form method="POST" action="{{ route('products.destroy', $p->id) }}" class="inline ml-2"
                              onsubmit="return confirm('Hapus produk ini?')">
                            @csrf @method('DELETE')
                            <button class="text-red-600 underline">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-6 text-slate-500">Belum ada produk.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
