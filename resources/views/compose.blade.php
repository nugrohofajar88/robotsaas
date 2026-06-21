@extends('layouts.app')
@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-semibold">Compose</h1>
    <a href="{{ route('dashboard') }}" class="text-sm text-slate-600 underline">← Dashboard</a>
</div>

<div class="bg-white rounded-xl shadow p-6 mb-6">
    @if ($errors->any())
        <div class="mb-4 rounded bg-red-100 text-red-700 px-4 py-2 text-sm">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    @if (session('error_caption'))
        <div class="mb-4 rounded bg-amber-50 border border-amber-200 text-amber-800 px-4 py-2 text-sm">
            Gagal generate caption: {{ session('error_caption') }}
        </div>
    @endif

    {{-- Form 1: generate caption dengan AI --}}
    <form method="POST" action="{{ route('compose.generate') }}" class="space-y-2 mb-5 pb-5 border-b border-slate-100">
        @csrf
        <label class="block text-sm font-medium">✨ Generate caption dengan AI</label>
        <div class="flex gap-2">
            <input name="prompt" value="{{ session('prompt') }}"
                   placeholder="mis. promo akhir tahun untuk produk baru"
                   class="flex-1 rounded border-slate-300 border px-3 py-2">
            <button class="bg-violet-600 text-white rounded px-4 py-2 text-sm font-medium whitespace-nowrap">Generate</button>
        </div>
        <p class="text-xs text-slate-400">Hasil AI muncul di kolom Caption — bisa kamu edit sebelum posting.</p>
    </form>

    {{-- Form 2: posting --}}
    <form method="POST" action="{{ route('compose') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm mb-1">Caption</label>
            <textarea name="caption" rows="5" required
                      class="w-full rounded border-slate-300 border px-3 py-2">{{ old('caption', session('generated')) }}</textarea>
        </div>
        <div>
            <label class="block text-sm mb-1">URL Gambar <span class="text-slate-400">(publik — wajib untuk Instagram)</span></label>
            <input name="image_url" type="url" value="{{ old('image_url') }}" placeholder="https://..."
                   class="w-full rounded border-slate-300 border px-3 py-2">
            <p class="text-xs text-slate-400 mt-1">Harus URL publik yang bisa diakses Meta. FB bisa tanpa gambar.</p>
        </div>
        <div>
            <span class="block text-sm mb-1">Publikasikan ke</span>
            <label class="inline-flex items-center gap-2 mr-4 {{ $hasFacebook ? '' : 'opacity-40' }}">
                <input type="checkbox" name="platforms[]" value="facebook" {{ $hasFacebook ? '' : 'disabled' }}>
                Facebook {{ $hasFacebook ? '' : '(belum tersambung)' }}
            </label>
            <label class="inline-flex items-center gap-2 {{ $hasInstagram ? '' : 'opacity-40' }}">
                <input type="checkbox" name="platforms[]" value="instagram" {{ $hasInstagram ? '' : 'disabled' }}>
                Instagram {{ $hasInstagram ? '' : '(belum tersambung)' }}
            </label>
        </div>
        <button class="bg-slate-900 text-white rounded px-4 py-2 font-medium">Posting</button>
        @if (! $hasFacebook && ! $hasInstagram)
            <a href="{{ route('channels') }}" class="text-sm underline text-slate-600 ml-2">Sambungkan channel dulu →</a>
        @endif
    </form>
</div>

<div class="bg-white rounded-xl shadow p-6">
    <h2 class="font-medium mb-4">Riwayat ({{ $posts->count() }})</h2>
    @forelse ($posts as $p)
        <div class="border-b border-slate-100 py-3 last:border-0">
            <div class="flex items-center justify-between">
                <span class="text-sm">{{ \Illuminate\Support\Str::limit($p->caption, 80) }}</span>
                <span class="text-xs px-2 py-0.5 rounded
                    {{ $p->status === 'published' ? 'bg-green-100 text-green-700' : ($p->status === 'failed' ? 'bg-red-100 text-red-700' : 'bg-slate-100') }}">
                    {{ $p->status }}
                </span>
            </div>
            <div class="text-xs text-slate-400 mt-1">
                {{ implode(', ', $p->platforms) }} · {{ $p->created_at->diffForHumans() }}
                @foreach (($p->result ?? []) as $platform => $r)
                    @if (! ($r['ok'] ?? false))
                        <div class="text-red-500">⚠ {{ $platform }}: {{ \Illuminate\Support\Str::limit($r['error'] ?? '', 120) }}</div>
                    @endif
                @endforeach
            </div>
        </div>
    @empty
        <p class="text-sm text-slate-500">Belum ada postingan.</p>
    @endforelse
</div>
@endsection
