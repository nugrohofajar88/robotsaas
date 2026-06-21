@extends('layouts.app')
@section('content')
<div class="mb-lg">
    <h1 class="text-headline-lg font-bold">Channels</h1>
    <p class="text-body-md text-on-surface-variant">Hubungkan akun media sosial & WhatsApp.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-lg">
    <div class="bg-white rounded-2xl card-shadow border border-outline-variant/30 p-lg">
        <div class="bg-secondary/10 w-fit p-3 rounded-xl mb-md"><span class="material-symbols-outlined text-secondary text-2xl">hub</span></div>
        <h2 class="text-title-lg font-semibold mb-1">Facebook & Instagram</h2>
        <p class="text-body-sm text-on-surface-variant mb-md">Klik “Izinkan” di halaman Facebook — token tersimpan aman untuk posting otomatis.</p>
        @if ($metaConfigured)
            <a href="{{ route('oauth.meta.redirect') }}" class="inline-flex items-center gap-2 bg-secondary text-on-secondary rounded-lg px-4 py-2.5 text-label-md font-semibold">
                <span class="material-symbols-outlined text-[18px]">link</span> Sambungkan Facebook & Instagram
            </a>
        @else
            <p class="text-body-sm text-on-tertiary-container bg-tertiary-container/15 rounded-lg px-3 py-2">META_APP_ID belum diisi di .env.</p>
        @endif
        <p class="text-[12px] text-on-surface-variant mt-md border-t border-outline-variant/30 pt-3">
            💬 <b>WhatsApp</b> disiapkan oleh admin: kirim nomor WA-mu, lalu scan QR sekali.
        </p>
    </div>

    <div class="bg-white rounded-2xl card-shadow border border-outline-variant/30 p-lg">
        <h2 class="text-title-lg font-semibold mb-md">Tersambung ({{ $connections->count() }})</h2>
        <div class="divide-y divide-outline-variant/20">
            @forelse ($connections as $c)
                <div class="flex items-center justify-between py-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-lg bg-primary/10 text-primary flex items-center justify-center">
                            <span class="material-symbols-outlined text-[20px]">{{ $c->channel === 'instagram' ? 'photo_camera' : ($c->channel === 'whatsapp' ? 'chat' : 'thumb_up') }}</span>
                        </div>
                        <div class="min-w-0">
                            <div class="font-semibold truncate">{{ $c->meta['name'] ?? $c->meta['username'] ?? $c->meta['phone'] ?? $c->external_id }}</div>
                            <div class="text-[11px] text-on-surface-variant capitalize">{{ $c->channel }}
                                @if ($c->token_expires_at)· <span class="{{ $c->isExpiring() ? 'text-error' : '' }}">token s.d. {{ $c->token_expires_at->format('d M Y') }}</span>@endif
                            </div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('channels.destroy', $c) }}" onsubmit="return confirm('Putuskan channel ini?')">
                        @csrf @method('DELETE')
                        <button class="text-error font-semibold text-body-sm">Putus</button>
                    </form>
                </div>
            @empty
                <p class="text-body-sm text-on-surface-variant py-4">Belum ada channel tersambung.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
