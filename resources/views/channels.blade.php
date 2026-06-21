@extends('layouts.app')
@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-semibold">Channels</h1>
    <a href="{{ route('dashboard') }}" class="text-sm text-slate-600 underline">← Dashboard</a>
</div>

<div class="bg-white rounded-xl shadow p-6 mb-6">
    <h2 class="font-medium mb-1">Sambungkan akun</h2>
    <p class="text-sm text-slate-500 mb-4">
        Hubungkan Facebook Page & Instagram bisnis untuk posting otomatis.
        Kamu cukup klik “Izinkan” di halaman Facebook — token tersimpan aman.
    </p>

    @if ($metaConfigured)
        <a href="{{ route('oauth.meta.redirect') }}"
           class="inline-block bg-[#1877F2] text-white rounded px-4 py-2 text-sm font-medium">
            🔗 Sambungkan Facebook &amp; Instagram
        </a>
    @else
        <p class="text-sm text-amber-700 bg-amber-50 border border-amber-200 rounded px-3 py-2">
            META_APP_ID belum diisi di .env — set kredensial Meta app dulu untuk mengaktifkan tombol.
        </p>
    @endif

    <p class="text-xs text-slate-400 mt-4 border-t border-slate-100 pt-3">
        💬 <b>WhatsApp</b> disiapkan oleh admin: kirim nomor WA-mu, lalu scan QR sekali. Hubungi admin untuk mengaktifkan.
    </p>
</div>

<div class="bg-white rounded-xl shadow p-6">
    <h2 class="font-medium mb-4">Tersambung ({{ $connections->count() }})</h2>

    @forelse ($connections as $c)
        <div class="flex items-center justify-between border-b border-slate-100 py-3 last:border-0">
            <div>
                <span class="inline-block text-xs px-2 py-0.5 rounded bg-slate-100 capitalize">{{ $c->channel }}</span>
                <span class="ml-2 font-medium">{{ $c->meta['name'] ?? $c->meta['username'] ?? $c->external_id }}</span>
                @if ($c->token_expires_at)
                    <span class="ml-2 text-xs {{ $c->isExpiring() ? 'text-red-600' : 'text-slate-400' }}">
                        token s.d. {{ $c->token_expires_at->format('d M Y') }}
                    </span>
                @endif
            </div>
            <form method="POST" action="{{ route('channels.destroy', $c) }}"
                  onsubmit="return confirm('Putuskan channel ini?')">
                @csrf @method('DELETE')
                <button class="text-sm text-red-600 underline">Putus</button>
            </form>
        </div>
    @empty
        <p class="text-sm text-slate-500">Belum ada channel tersambung.</p>
    @endforelse
</div>
@endsection
