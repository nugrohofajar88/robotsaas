@extends('layouts.app')
@section('content')
<div class="mb-lg">
    <h1 class="text-headline-lg font-bold">Pipeline Lead</h1>
    <p class="text-body-md text-on-surface-variant">Geser prospek sesuai tahapannya, dari Baru sampai Selesai.</p>
</div>

<div class="flex gap-lg overflow-x-auto pb-4">
    @foreach ($stages as $stage)
        @php $items = $byStage[$stage] ?? collect(); @endphp
        <div class="bg-surface-container rounded-xl p-3 w-80 shrink-0">
            <div class="flex items-center justify-between mb-3 px-1">
                <h2 class="font-semibold capitalize flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-primary"></span> {{ $stage }}
                </h2>
                <span class="text-label-sm bg-white rounded-full px-2 py-0.5 text-on-surface-variant font-semibold">{{ $items->count() }}</span>
            </div>
            <div class="space-y-3">
                @forelse ($items as $conv)
                    <div class="bg-white rounded-xl card-shadow border border-outline-variant/30 p-3">
                        <a href="{{ route('inbox.show', $conv->id) }}" class="flex items-center gap-2 mb-2">
                            <div class="w-9 h-9 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold text-sm shrink-0">
                                {{ strtoupper(mb_substr($conv->contact->name ?? $conv->contact->phone, 0, 1)) }}
                            </div>
                            <div class="min-w-0">
                                <div class="font-semibold text-body-sm truncate">{{ $conv->contact->name ?? $conv->contact->phone }}</div>
                                <div class="text-[11px] text-on-surface-variant truncate">{{ \Illuminate\Support\Str::limit(optional($conv->latestMessage)->body, 36) ?: '—' }}</div>
                            </div>
                        </a>
                        <div class="flex items-center justify-between">
                            @include('partials.stage-form', ['conv' => $conv])
                            <span class="text-[10px] text-outline">{{ optional($conv->last_message_at)->diffForHumans(short: true) }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-[11px] text-on-surface-variant px-1 py-3 text-center">Kosong</p>
                @endforelse
            </div>
        </div>
    @endforeach
</div>
@endsection
