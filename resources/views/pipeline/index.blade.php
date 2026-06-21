@extends('layouts.app')
@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-semibold">Pipeline</h1>
    <div class="flex gap-3 items-center">
        <a href="{{ route('inbox') }}" class="text-sm text-slate-600 underline">Inbox</a>
        <a href="{{ route('dashboard') }}" class="text-sm text-slate-600 underline">← Dashboard</a>
    </div>
</div>

<div class="flex gap-4 overflow-x-auto pb-4">
    @foreach ($stages as $stage)
        @php $items = $byStage[$stage] ?? collect(); @endphp
        <div class="bg-slate-100 rounded-xl p-3 w-72 shrink-0">
            <div class="flex items-center justify-between mb-3 px-1">
                <h2 class="font-medium capitalize">{{ $stage }}</h2>
                <span class="text-xs bg-white rounded-full px-2 py-0.5 text-slate-500">{{ $items->count() }}</span>
            </div>

            <div class="space-y-2">
                @forelse ($items as $conv)
                    <div class="bg-white rounded-lg shadow-sm p-3">
                        <a href="{{ route('inbox.show', $conv->id) }}" class="block">
                            <div class="font-medium text-sm">{{ $conv->contact->name ?? $conv->contact->phone }}</div>
                            <div class="text-xs text-slate-400 truncate">
                                {{ \Illuminate\Support\Str::limit(optional($conv->latestMessage)->body, 50) ?: '—' }}
                            </div>
                        </a>
                        <div class="mt-2 flex items-center justify-between">
                            @include('partials.stage-form', ['conv' => $conv])
                            <span class="text-[10px] text-slate-300">{{ optional($conv->last_message_at)->diffForHumans() }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 px-1 py-2">—</p>
                @endforelse
            </div>
        </div>
    @endforeach
</div>
@endsection
