@extends('layouts.app')
@section('content')
<div class="flex items-center justify-between mb-4">
    <div>
        <a href="{{ route('inbox') }}" class="text-sm text-slate-600 underline">← Inbox</a>
        <h1 class="text-xl font-semibold mt-1">
            {{ $conv->contact->name ?? $conv->contact->phone }}
            <span class="text-sm text-slate-400">{{ $conv->contact->phone }}</span>
        </h1>
    </div>
    <div class="flex items-center gap-3">
        @include('partials.stage-form', ['conv' => $conv])
        <form method="POST" action="{{ route('inbox.toggle-ai', $conv->id) }}">
            @csrf
            <button class="text-sm rounded px-3 py-1.5 border {{ $conv->ai_enabled ? 'bg-green-50 border-green-300 text-green-700' : 'bg-slate-100 border-slate-300 text-slate-600' }}">
                {{ $conv->ai_enabled ? '🤖 AI aktif' : '✋ Ambil alih (AI off)' }}
            </button>
        </form>
    </div>
</div>

<div class="bg-white rounded-xl shadow p-4 mb-4 space-y-2 max-h-[60vh] overflow-y-auto">
    @foreach ($messages as $m)
        @php $mine = $m->direction === 'out'; @endphp
        <div class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">
            <div class="rounded-2xl px-3 py-2 max-w-[75%] text-sm
                {{ $mine ? ($m->sender === 'ai' ? 'bg-violet-100' : 'bg-green-100') : 'bg-slate-100' }}">
                <div class="whitespace-pre-wrap">{{ $m->body }}</div>
                <div class="text-[10px] text-slate-400 mt-0.5">
                    {{ $m->sender }} · {{ $m->created_at->format('d/m H:i') }}
                </div>
            </div>
        </div>
    @endforeach
</div>

<form method="POST" action="{{ route('inbox.reply', $conv->id) }}" class="bg-white rounded-xl shadow p-3 flex gap-2">
    @csrf
    <input name="body" required autofocus placeholder="Tulis balasan…"
           class="flex-1 rounded border-slate-300 border px-3 py-2">
    <button class="bg-slate-900 text-white rounded px-4 py-2 text-sm font-medium">Kirim</button>
</form>
<p class="text-xs text-slate-400 mt-2">Mengirim manual akan tampil sebagai pesan operator. Matikan AI bila ingin ambil alih penuh.</p>
@endsection
