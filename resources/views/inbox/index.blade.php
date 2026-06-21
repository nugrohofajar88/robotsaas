@extends('layouts.app')
@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-semibold">Inbox</h1>
    <a href="{{ route('dashboard') }}" class="text-sm text-slate-600 underline">← Dashboard</a>
</div>

<div class="bg-white rounded-xl shadow divide-y divide-slate-100">
    @forelse ($conversations as $c)
        <a href="{{ route('inbox.show', $c->id) }}" class="flex items-center justify-between px-5 py-3 hover:bg-slate-50">
            <div class="min-w-0">
                <div class="font-medium">
                    {{ $c->contact->name ?? $c->contact->phone }}
                    <span class="text-xs text-slate-400 ml-1">{{ $c->contact->phone }}</span>
                </div>
                <div class="text-sm text-slate-500 truncate max-w-md">
                    {{ \Illuminate\Support\Str::limit(optional($c->latestMessage)->body, 60) ?: '—' }}
                </div>
            </div>
            <div class="text-right shrink-0 ml-3">
                @if ($c->unread > 0)
                    <span class="inline-block bg-green-500 text-white text-xs rounded-full px-2 py-0.5">{{ $c->unread }}</span>
                @endif
                <div class="text-xs text-slate-400 mt-1">{{ optional($c->last_message_at)->diffForHumans() }}</div>
                <span class="text-[10px] bg-slate-100 rounded px-1.5 py-0.5 capitalize text-slate-500">{{ $c->stage }}</span>
                @unless ($c->ai_enabled)
                    <span class="text-xs text-amber-600">AI off</span>
                @endunless
            </div>
        </a>
    @empty
        <p class="text-sm text-slate-500 px-5 py-6">Belum ada percakapan masuk.</p>
    @endforelse
</div>
@endsection
