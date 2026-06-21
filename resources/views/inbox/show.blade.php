@extends('layouts.app')
@section('content')
<div class="bg-white rounded-2xl card-shadow border border-outline-variant/30 flex flex-col h-[calc(100vh-160px)] overflow-hidden">
    {{-- Header --}}
    <header class="flex items-center justify-between px-lg py-md border-b border-outline-variant/40 shrink-0">
        <div class="flex items-center gap-md min-w-0">
            <a href="{{ route('inbox') }}" class="p-2 hover:bg-surface-container rounded-full text-on-surface-variant"><span class="material-symbols-outlined">arrow_back</span></a>
            <div class="w-10 h-10 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold shrink-0">
                {{ strtoupper(mb_substr($conv->contact->name ?? $conv->contact->phone, 0, 1)) }}
            </div>
            <div class="min-w-0">
                <h2 class="text-title-lg font-semibold truncate">{{ $conv->contact->name ?? $conv->contact->phone }}</h2>
                <p class="text-body-sm text-on-surface-variant truncate">{{ $conv->contact->phone }}</p>
            </div>
        </div>
        <div class="flex items-center gap-md shrink-0">
            @include('partials.stage-form', ['conv' => $conv])
            <form method="POST" action="{{ route('inbox.toggle-ai', $conv->id) }}">
                @csrf
                <button class="flex items-center gap-1 text-label-sm font-semibold rounded-full px-3 py-1.5 {{ $conv->ai_enabled ? 'bg-primary-container/10 text-primary' : 'bg-surface-variant text-on-surface-variant' }}">
                    <span class="material-symbols-outlined text-[16px]" style="font-variation-settings:'FILL' {{ $conv->ai_enabled ? 1 : 0 }};">smart_toy</span>
                    {{ $conv->ai_enabled ? 'AI Aktif' : 'Ambil Alih' }}
                </button>
            </form>
        </div>
    </header>

    {{-- Messages --}}
    <div class="flex-1 overflow-y-auto p-lg flex flex-col gap-md bg-surface-container-low">
        @foreach ($messages as $m)
            @php $out = $m->direction === 'out'; @endphp
            <div class="flex flex-col {{ $out ? 'items-end self-end' : 'items-start' }} max-w-[80%]">
                @if ($m->sender === 'ai')
                    <div class="flex items-center gap-1 mb-1 text-[10px] text-primary font-bold">
                        RobotSaaS AI <span class="material-symbols-outlined text-xs" style="font-variation-settings:'FILL' 1;">smart_toy</span>
                    </div>
                @endif
                <div class="p-3 shadow-sm rounded-2xl {{ $out ? 'bg-primary-container/15 rounded-tr-sm' : 'bg-white border border-outline-variant/40 rounded-tl-sm' }}">
                    <p class="text-body-md whitespace-pre-wrap">{{ $m->body }}</p>
                    <p class="text-[10px] text-right mt-1 text-on-surface-variant">{{ $m->created_at->format('H:i') }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Reply --}}
    <footer class="p-md border-t border-outline-variant/40 shrink-0">
        <form method="POST" action="{{ route('inbox.reply', $conv->id) }}" class="flex items-end gap-md">
            @csrf
            <textarea name="body" rows="1" required placeholder="Ketik balasan…"
                      class="flex-1 bg-surface-container-low border border-outline-variant rounded-2xl px-4 py-2.5 resize-none focus:ring-2 focus:ring-primary/30 focus:border-primary outline-none"></textarea>
            <button class="bg-primary text-on-primary rounded-full w-11 h-11 flex items-center justify-center shrink-0 hover:opacity-90"><span class="material-symbols-outlined">send</span></button>
        </form>
        <p class="text-[11px] text-on-surface-variant mt-1">Kirim manual tampil sebagai pesan operator. Matikan AI untuk ambil alih penuh.</p>
    </footer>
</div>
@endsection
