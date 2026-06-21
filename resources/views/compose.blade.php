@extends('layouts.app')
@section('content')
<div class="mb-lg">
    <h1 class="text-headline-lg font-bold">Compose</h1>
    <p class="text-body-md text-on-surface-variant">Buat konten dengan AI lalu posting ke Facebook & Instagram.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-lg">
    {{-- Kiri: AI tools + posting --}}
    <div class="lg:col-span-2 space-y-lg">
        @if ($errors->any())
            <div class="rounded-lg bg-error-container text-on-error-container px-4 py-2 text-body-sm">
                <ul class="list-disc list-inside">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        {{-- AI generators --}}
        <div class="bg-white rounded-2xl card-shadow border border-outline-variant/30 p-lg space-y-md">
            <h2 class="text-title-lg font-semibold flex items-center gap-2"><span class="material-symbols-outlined text-primary">auto_awesome</span> Asisten AI</h2>

            @if (session('error_caption'))
                <div class="rounded-lg bg-tertiary-container/15 text-on-tertiary-container px-3 py-2 text-body-sm">Caption: {{ session('error_caption') }}</div>
            @endif
            @if (session('error_image'))
                <div class="rounded-lg bg-tertiary-container/15 text-on-tertiary-container px-3 py-2 text-body-sm">Gambar: {{ session('error_image') }}</div>
            @endif

            {{-- Caption --}}
            <form method="POST" action="{{ route('compose.generate') }}" class="space-y-2">
                @csrf
                <label class="text-label-md font-semibold">✨ Generate caption</label>
                @if ($products->isNotEmpty())
                    <select name="product_id" class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2.5 text-body-sm">
                        <option value="">— tanpa produk (caption umum) —</option>
                        @foreach ($products as $pr)
                            <option value="{{ $pr->id }}" @selected(session('product_id') == $pr->id)>{{ $pr->nama_produk }} (Rp {{ number_format($pr->harga, 0, ',', '.') }})</option>
                        @endforeach
                    </select>
                @endif
                <div class="flex gap-2">
                    <input name="prompt" value="{{ session('prompt') }}" placeholder="arahan (mis. tekankan diskon, gaya santai)"
                           class="flex-1 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2.5">
                    <button class="bg-primary text-on-primary rounded-lg px-4 py-2.5 text-label-md font-semibold whitespace-nowrap">Generate</button>
                </div>
            </form>

            <div class="grid sm:grid-cols-2 gap-md pt-2 border-t border-outline-variant/30">
                {{-- Image gen --}}
                <form method="POST" action="{{ route('compose.image') }}" class="space-y-2">
                    @csrf
                    <label class="text-label-md font-semibold">🖼️ Generate gambar</label>
                    <input name="image_prompt" value="{{ session('image_prompt') }}" placeholder="deskripsi gambar"
                           class="w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2.5 text-body-sm">
                    <div class="flex gap-2">
                        <select name="aspect" class="rounded-lg border border-outline-variant bg-surface-container-low px-2 py-2 text-body-sm">
                            <option>1:1</option><option>4:3</option><option>3:4</option><option>16:9</option><option>9:16</option>
                        </select>
                        <button class="flex-1 bg-secondary text-on-secondary rounded-lg px-3 py-2 text-label-sm font-semibold">Generate</button>
                    </div>
                </form>
                {{-- Upload --}}
                <form method="POST" action="{{ route('compose.upload') }}" enctype="multipart/form-data" class="space-y-2">
                    @csrf
                    <label class="text-label-md font-semibold">📁 Upload gambar</label>
                    <input type="file" name="image_file" accept="image/*" required
                           class="w-full text-body-sm file:mr-2 file:rounded-lg file:border-0 file:bg-surface-container-high file:px-3 file:py-1.5 file:text-on-surface-variant">
                    <button class="w-full bg-surface-container-high text-on-surface-variant rounded-lg px-3 py-2 text-label-sm font-semibold">Upload</button>
                </form>
            </div>
        </div>

        {{-- Posting --}}
        <form method="POST" action="{{ route('compose') }}" class="bg-white rounded-2xl card-shadow border border-outline-variant/30 p-lg space-y-md">
            @csrf
            <h2 class="text-title-lg font-semibold">Postingan</h2>
            <div>
                <label class="text-label-md font-semibold">Caption</label>
                <textarea name="caption" rows="5" required class="w-full mt-1 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2.5">{{ old('caption', session('generated')) }}</textarea>
            </div>
            <div>
                <label class="text-label-md font-semibold">URL Gambar <span class="text-outline font-normal">(publik — wajib untuk IG)</span></label>
                <input name="image_url" type="url" value="{{ old('image_url', session('image_url')) }}" placeholder="https://..."
                       class="w-full mt-1 rounded-lg border border-outline-variant bg-surface-container-low px-3 py-2.5">
                @if (session('image_url'))
                    <img src="{{ session('image_url') }}" alt="preview" class="mt-2 rounded-xl border max-h-48">
                @endif
            </div>
            <div class="flex items-center gap-lg">
                <label class="inline-flex items-center gap-2 {{ $hasFacebook ? '' : 'opacity-40' }}">
                    <input type="checkbox" name="platforms[]" value="facebook" class="rounded text-primary" {{ $hasFacebook ? '' : 'disabled' }}>
                    <span class="material-symbols-outlined text-secondary">thumb_up</span> Facebook
                </label>
                <label class="inline-flex items-center gap-2 {{ $hasInstagram ? '' : 'opacity-40' }}">
                    <input type="checkbox" name="platforms[]" value="instagram" class="rounded text-primary" {{ $hasInstagram ? '' : 'disabled' }}>
                    <span class="material-symbols-outlined text-tertiary">photo_camera</span> Instagram
                </label>
            </div>
            <div class="flex items-center gap-3">
                <button class="bg-primary text-on-primary rounded-lg px-5 py-2.5 font-semibold">Posting</button>
                @if (! $hasFacebook && ! $hasInstagram)
                    <a href="{{ route('channels') }}" class="text-primary text-body-sm font-semibold">Sambungkan channel dulu →</a>
                @endif
            </div>
        </form>
    </div>

    {{-- Kanan: riwayat --}}
    <div class="bg-white rounded-2xl card-shadow border border-outline-variant/30 p-lg">
        <h2 class="text-title-lg font-semibold mb-md">Riwayat</h2>
        <div class="space-y-3">
            @forelse ($posts as $p)
                <div class="border-b border-outline-variant/30 pb-3 last:border-0">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-body-sm truncate">{{ \Illuminate\Support\Str::limit($p->caption, 50) }}</span>
                        <span class="text-[10px] px-2 py-0.5 rounded-full font-bold shrink-0
                            {{ $p->status === 'published' ? 'bg-primary-container/15 text-on-primary-container' : ($p->status === 'failed' ? 'bg-error-container text-on-error-container' : 'bg-surface-variant text-on-surface-variant') }}">
                            {{ $p->status }}
                        </span>
                    </div>
                    <div class="text-[11px] text-on-surface-variant mt-1">{{ implode(', ', $p->platforms) }} · {{ $p->created_at->diffForHumans() }}</div>
                    @foreach (($p->result ?? []) as $plat => $r)
                        @if (! ($r['ok'] ?? false))
                            <div class="text-[11px] text-error">⚠ {{ $plat }}: {{ \Illuminate\Support\Str::limit($r['error'] ?? '', 80) }}</div>
                        @endif
                    @endforeach
                </div>
            @empty
                <p class="text-body-sm text-on-surface-variant">Belum ada postingan.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
