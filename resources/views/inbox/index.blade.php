@extends('layouts.app')
@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-md mb-lg">
    <div>
        <h1 class="text-headline-lg font-bold text-primary">WhatsApp Inbox</h1>
        <p class="text-body-md text-on-surface-variant">Kelola percakapan & balas calon pembeli.</p>
    </div>
    <form method="POST" action="{{ route('inbox.toggle-pause') }}">
        @csrf
        <button class="flex items-center gap-2 rounded-lg px-4 py-2.5 text-label-md font-semibold border
            {{ $aiPaused ? 'bg-tertiary-container/15 text-on-tertiary-container border-tertiary/40' : 'bg-primary-container/10 text-primary border-primary/30' }}">
            <span class="material-symbols-outlined text-[18px]">{{ $aiPaused ? 'play_arrow' : 'pause' }}</span>
            {{ $aiPaused ? 'AI Dijeda — Aktifkan' : 'Jeda AI (semua chat)' }}
        </button>
    </form>
</div>

@if ($aiPaused)
    <div class="mb-lg rounded-lg bg-tertiary-container/15 text-on-tertiary-container px-4 py-2.5 text-body-sm flex items-center gap-2">
        <span class="material-symbols-outlined text-[18px]">pause_circle</span>
        AI sedang dijeda untuk semua percakapan. Pesan tetap masuk & tersimpan, tapi AI tidak membalas otomatis.
    </div>
@endif

<div class="bg-white rounded-2xl card-shadow border border-outline-variant/30 overflow-hidden divide-y divide-outline-variant/20">
    @forelse ($conversations as $c)
        <a href="{{ route('inbox.show', $c->id) }}" class="flex gap-md items-start p-md hover:bg-surface-container-high transition-colors {{ $c->unread > 0 ? 'bg-primary-container/[0.04]' : '' }}">
            <div class="relative shrink-0">
                <div class="w-12 h-12 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold">
                    {{ strtoupper(mb_substr($c->contact->name ?? $c->contact->phone, 0, 1)) }}
                </div>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex justify-between items-center mb-1">
                    <h3 class="text-title-lg font-semibold truncate">{{ $c->contact->name ?? $c->contact->phone }}</h3>
                    <span class="text-label-sm text-outline shrink-0 ml-2">{{ optional($c->last_message_at)->diffForHumans(short: true) }}</span>
                </div>
                <div class="flex items-center gap-sm mb-1">
                    <span class="px-2 py-0.5 bg-surface-variant text-on-surface-variant rounded text-[10px] uppercase tracking-wider font-semibold">{{ $c->stage }}</span>
                    @if ($c->ai_enabled)
                        <span class="flex items-center gap-1 px-2 py-0.5 bg-primary-container/10 text-primary rounded text-[10px] font-semibold">
                            <span class="material-symbols-outlined text-[12px]" style="font-variation-settings:'FILL' 1;">smart_toy</span> AI Aktif
                        </span>
                    @else
                        <span class="flex items-center gap-1 px-2 py-0.5 bg-surface-variant text-on-surface-variant rounded text-[10px] font-semibold">
                            <span class="material-symbols-outlined text-[12px]">person</span> Manual
                        </span>
                    @endif
                </div>
                <div class="flex justify-between items-end gap-2">
                    <p class="text-body-sm text-on-surface-variant truncate">{{ \Illuminate\Support\Str::limit(optional($c->latestMessage)->body, 60) ?: '—' }}</p>
                    @if ($c->unread > 0)
                        <span class="bg-primary text-on-primary min-w-5 h-5 px-1.5 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0">{{ $c->unread }}</span>
                    @endif
                </div>
            </div>
        </a>
    @empty
        <div class="p-2xl text-center">
            <div class="w-24 h-24 bg-primary/10 rounded-full flex items-center justify-center mx-auto mb-lg">
                <span class="material-symbols-outlined text-primary text-5xl">forum</span>
            </div>
            <h2 class="text-headline-md font-semibold mb-sm">Belum ada percakapan</h2>
            <p class="text-body-md text-on-surface-variant">Pesan WhatsApp dari pelanggan akan muncul di sini.</p>
        </div>
    @endforelse
</div>
@endsection
