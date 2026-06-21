@extends('layouts.app')
@section('content')
<div class="flex items-center justify-between mb-lg">
    <div>
        <h1 class="text-headline-lg font-bold">Produk</h1>
        <p class="text-body-md text-on-surface-variant">Katalog produk — dipakai AI saat membalas & membuat caption.</p>
    </div>
    <div class="flex gap-3 items-center">
        <a href="{{ route('categories.index') }}" class="text-on-surface-variant font-semibold text-body-sm hover:text-primary">Kategori</a>
        <a href="{{ route('products.create') }}" class="bg-primary text-on-primary rounded-lg px-4 py-2.5 text-label-md font-semibold flex items-center gap-1">
            <span class="material-symbols-outlined text-[18px]">add</span> Produk
        </a>
    </div>
</div>

<div class="bg-white rounded-2xl card-shadow border border-outline-variant/30 overflow-hidden">
    <table class="w-full text-body-sm">
        <thead class="bg-surface-container-low text-on-surface-variant text-left">
            <tr>
                <th class="px-lg py-3 font-semibold uppercase text-label-sm tracking-wider">Produk</th>
                <th class="px-lg py-3 font-semibold uppercase text-label-sm tracking-wider">Kategori</th>
                <th class="px-lg py-3 font-semibold uppercase text-label-sm tracking-wider text-right">Harga</th>
                <th class="px-lg py-3 font-semibold uppercase text-label-sm tracking-wider text-right">Qty</th>
                <th class="px-lg py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-outline-variant/20">
            @forelse ($products as $p)
                <tr class="hover:bg-surface-container-low transition-colors">
                    <td class="px-lg py-3">
                        <div class="flex items-center gap-3">
                            @if ($p->imageUrl())
                                <img src="{{ $p->imageUrl() }}" alt="" class="w-11 h-11 rounded-lg object-cover border border-outline-variant/40">
                            @else
                                <div class="w-11 h-11 rounded-lg bg-surface-container-high flex items-center justify-center text-outline"><span class="material-symbols-outlined">inventory_2</span></div>
                            @endif
                            <div>
                                <div class="font-semibold">{{ $p->nama_produk }}</div>
                                @if ($p->keterangan)<div class="text-[11px] text-on-surface-variant">{{ \Illuminate\Support\Str::limit($p->keterangan, 50) }}</div>@endif
                            </div>
                        </div>
                    </td>
                    <td class="px-lg py-3 text-on-surface-variant">
                        @if ($p->category)<span class="px-2 py-0.5 bg-surface-variant rounded-full text-[11px]">{{ $p->category->name }}</span>@else — @endif
                    </td>
                    <td class="px-lg py-3 text-right font-semibold">Rp {{ number_format($p->harga, 0, ',', '.') }}</td>
                    <td class="px-lg py-3 text-right">{{ $p->qty }}</td>
                    <td class="px-lg py-3 text-right whitespace-nowrap">
                        <a href="{{ route('products.edit', $p->id) }}" class="text-primary font-semibold">Edit</a>
                        <form method="POST" action="{{ route('products.destroy', $p->id) }}" class="inline ml-2" onsubmit="return confirm('Hapus produk ini?')">
                            @csrf @method('DELETE')
                            <button class="text-error font-semibold">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-lg py-2xl text-center">
                    <span class="material-symbols-outlined text-5xl text-outline-variant">inventory_2</span>
                    <p class="text-body-md text-on-surface-variant mt-2">Belum ada produk.</p>
                    <a href="{{ route('products.create') }}" class="inline-block mt-3 bg-primary text-on-primary rounded-lg px-4 py-2 text-label-md font-semibold">Tambah Produk</a>
                </td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
