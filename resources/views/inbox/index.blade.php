@extends('layouts.app')
@section('content')
<div class="flex items-center justify-between gap-md mb-md">
    <div>
        <h1 class="text-headline-md font-bold text-primary">WhatsApp Inbox</h1>
        @if ($aiPaused)
            <span class="text-body-sm text-on-tertiary-container">⏸️ AI dijeda — pesan tetap masuk, AI tidak membalas.</span>
        @endif
    </div>
    <form method="POST" action="{{ route('inbox.toggle-pause') }}">
        @csrf
        <button class="flex items-center gap-2 rounded-lg px-3 py-2 text-label-sm font-semibold border
            {{ $aiPaused ? 'bg-tertiary-container/15 text-on-tertiary-container border-tertiary/40' : 'bg-primary-container/10 text-primary border-primary/30' }}">
            <span class="material-symbols-outlined text-[18px]">{{ $aiPaused ? 'play_arrow' : 'pause' }}</span>
            {{ $aiPaused ? 'Aktifkan AI' : 'Jeda AI' }}
        </button>
    </form>
</div>

<div class="bg-white rounded-2xl card-shadow border border-outline-variant/30 overflow-hidden flex h-[calc(100vh-200px)]">
    {{-- Kiri: daftar percakapan --}}
    <div class="{{ $selected ? 'hidden md:flex' : 'flex' }} flex-col w-full md:w-[360px] border-r border-outline-variant/30 shrink-0">
        <div class="px-md py-3 border-b border-outline-variant/30 shrink-0">
            <h2 class="font-semibold text-on-surface-variant text-label-md uppercase tracking-wider">Percakapan ({{ $conversations->count() }})</h2>
        </div>
        <div class="flex-1 overflow-y-auto divide-y divide-outline-variant/20">
            @forelse ($conversations as $c)
                @php $active = $selected && $selected->id === $c->id; @endphp
                <a href="{{ route('inbox.show', $c->id) }}"
                   class="flex gap-3 items-start p-md transition-colors {{ $active ? 'bg-primary-container/[0.06] border-l-4 border-primary' : 'hover:bg-surface-container-high border-l-4 border-transparent' }}">
                    <div class="w-11 h-11 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold shrink-0">
                        {{ strtoupper(mb_substr($c->contact->name ?? $c->contact->phone, 0, 1)) }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex justify-between items-center mb-0.5">
                            <h3 class="font-semibold truncate">{{ $c->contact->name ?? $c->contact->phone }}</h3>
                            <span class="text-[10px] text-outline shrink-0 ml-2">{{ optional($c->last_message_at)->diffForHumans(short: true) }}</span>
                        </div>
                        <div class="flex items-center gap-1 mb-0.5">
                            <span class="px-1.5 py-0.5 bg-surface-variant text-on-surface-variant rounded text-[9px] uppercase tracking-wide font-semibold">{{ $c->stage }}</span>
                            @unless ($c->ai_enabled)<span class="text-[9px] text-tertiary font-semibold">AI off</span>@endunless
                        </div>
                        <div class="flex justify-between items-end gap-2">
                            <p class="text-body-sm text-on-surface-variant truncate">{{ \Illuminate\Support\Str::limit(optional($c->latestMessage)->body, 38) ?: '—' }}</p>
                            @if ($c->unread > 0)
                                <span class="bg-primary text-on-primary min-w-5 h-5 px-1.5 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0">{{ $c->unread }}</span>
                            @endif
                        </div>
                    </div>
                </a>
            @empty
                <p class="text-body-sm text-on-surface-variant p-lg text-center">Belum ada percakapan.</p>
            @endforelse
        </div>
    </div>

    {{-- Kanan: isi percakapan --}}
    <div class="{{ $selected ? 'flex' : 'hidden md:flex' }} flex-col flex-1 min-w-0 bg-surface-container-low">
        @if ($selected)
            {{-- Header --}}
            <header class="flex items-center justify-between px-md py-3 bg-white border-b border-outline-variant/30 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <a href="{{ route('inbox') }}" class="md:hidden p-1 text-on-surface-variant"><span class="material-symbols-outlined">arrow_back</span></a>
                    <div class="w-10 h-10 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold shrink-0">
                        {{ strtoupper(mb_substr($selected->contact->name ?? $selected->contact->phone, 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-semibold truncate">{{ $selected->contact->name ?? $selected->contact->phone }}</h2>
                        <p class="text-body-sm text-on-surface-variant truncate">{{ $selected->contact->phone }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    @include('partials.stage-form', ['conv' => $selected])
                    <form method="POST" action="{{ route('inbox.toggle-ai', $selected->id) }}">
                        @csrf
                        <button class="flex items-center gap-1 text-label-sm font-semibold rounded-full px-3 py-1.5 {{ $selected->ai_enabled ? 'bg-primary-container/10 text-primary' : 'bg-surface-variant text-on-surface-variant' }}">
                            <span class="material-symbols-outlined text-[16px]" style="font-variation-settings:'FILL' {{ $selected->ai_enabled ? 1 : 0 }};">smart_toy</span>
                            <span class="hidden sm:inline">{{ $selected->ai_enabled ? 'AI Aktif' : 'Ambil Alih' }}</span>
                        </button>
                    </form>
                </div>
            </header>

            {{-- Pesan --}}
            <div id="msgs" class="flex-1 overflow-y-auto p-lg flex flex-col gap-md">
                @foreach ($messages as $m)
                    @php $out = $m->direction === 'out'; @endphp
                    <div class="flex flex-col {{ $out ? 'items-end self-end' : 'items-start' }} max-w-[80%]">
                        @if ($m->sender === 'ai')
                            <div class="flex items-center gap-1 mb-1 text-[10px] text-primary font-bold">AI <span class="material-symbols-outlined text-xs" style="font-variation-settings:'FILL' 1;">smart_toy</span></div>
                        @elseif ($m->sender === 'operator' && $out)
                            <div class="mb-1 text-[10px] text-on-surface-variant font-bold">Operator</div>
                        @endif
                        <div class="p-3 shadow-sm rounded-2xl {{ $out ? 'bg-primary-container/15 rounded-tr-sm' : 'bg-white border border-outline-variant/40 rounded-tl-sm' }}">
                            <p class="text-body-md whitespace-pre-wrap">{{ $m->body }}</p>
                            <p class="text-[10px] text-right mt-1 text-on-surface-variant">{{ $m->created_at->format('H:i') }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Balas --}}
            <footer class="p-md bg-white border-t border-outline-variant/30 shrink-0">
                <form method="POST" action="{{ route('inbox.reply', $selected->id) }}" class="flex items-end gap-2">
                    @csrf
                    <textarea name="body" rows="1" required placeholder="Ketik balasan…"
                              class="flex-1 bg-surface-container-low border border-outline-variant rounded-2xl px-4 py-2.5 resize-none focus:ring-2 focus:ring-primary/30 focus:border-primary outline-none"></textarea>
                    <button class="bg-primary text-on-primary rounded-full w-11 h-11 flex items-center justify-center shrink-0 hover:opacity-90"><span class="material-symbols-outlined">send</span></button>
                </form>
            </footer>
        @else
            {{-- Empty state --}}
            <div class="flex-1 flex flex-col items-center justify-center text-center p-2xl">
                <div class="w-24 h-24 bg-primary/10 rounded-full flex items-center justify-center mb-lg">
                    <span class="material-symbols-outlined text-primary text-5xl">forum</span>
                </div>
                <h2 class="text-headline-md font-semibold mb-sm">Pilih percakapan</h2>
                <p class="text-body-md text-on-surface-variant max-w-sm">Pilih percakapan di kiri untuk membaca & membalas. Pesan WhatsApp masuk akan otomatis muncul di sini.</p>
            </div>
        @endif
    </div>
</div>

@if ($selected)
    <script>
        (function () {
            const el = document.getElementById('msgs');
            if (el) el.scrollTop = el.scrollHeight;
        })();
    </script>
@endif
@endsection
