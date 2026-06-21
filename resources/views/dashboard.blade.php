@extends('layouts.app')
@section('content')
<div class="space-y-xl">
    {{-- Welcome --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-lg">
        <div>
            <h1 class="text-headline-lg font-bold">Halo, {{ $user->name }}!</h1>
            <p class="text-body-md text-on-surface-variant">Selamat datang kembali. Berikut ikhtisar bisnis Anda hari ini.</p>
        </div>
        @if ($tenant)
            <div class="bg-primary-container/10 border border-primary/20 p-md rounded-xl flex items-center gap-md card-shadow">
                <div class="bg-primary p-2 rounded-lg text-on-primary"><span class="material-symbols-outlined">workspace_premium</span></div>
                <div>
                    <p class="text-label-md font-semibold text-primary">{{ $tenant->name }}</p>
                    <p class="text-body-sm text-on-surface-variant">
                        Paket {{ $tenant->plan?->name ?? 'Trial' }} ·
                        {{ $tenant->trial_ends_at && $tenant->trial_ends_at->isFuture() ? 'sisa trial '.(int) ceil(now()->floatDiffInDays($tenant->trial_ends_at)).' hari' : ucfirst($tenant->status) }}
                    </p>
                </div>
            </div>
        @endif
    </div>

    {{-- Action cards --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-lg">
        <a href="{{ route('compose') }}" class="group relative overflow-hidden bg-primary p-lg rounded-2xl transition-all hover:scale-[1.01] hover:shadow-lg">
            <div class="relative z-10">
                <div class="bg-white/20 w-fit p-3 rounded-xl mb-md"><span class="material-symbols-outlined text-white text-3xl">edit_note</span></div>
                <h3 class="text-white text-title-lg font-semibold mb-base">Tulis Postingan Baru</h3>
                <p class="text-white/80 text-body-sm">Rancang konten media sosial otomatis untuk brand Anda.</p>
            </div>
            <span class="material-symbols-outlined text-[120px] text-white absolute -right-4 -bottom-4 opacity-10 group-hover:opacity-20 transition-opacity">edit_square</span>
        </a>
        <a href="{{ route('inbox') }}" class="group relative overflow-hidden bg-white border border-outline-variant p-lg rounded-2xl card-shadow transition-all hover:scale-[1.01] hover:shadow-lg">
            <div class="relative z-10">
                <div class="bg-secondary/10 w-fit p-3 rounded-xl mb-md"><span class="material-symbols-outlined text-secondary text-3xl">chat_bubble</span></div>
                <h3 class="text-on-surface text-title-lg font-semibold mb-base">Buka WhatsApp Inbox</h3>
                <p class="text-on-surface-variant text-body-sm">Balas pesan dari calon pembeli dengan bantuan AI.</p>
            </div>
            <span class="material-symbols-outlined text-[120px] text-secondary absolute -right-4 -bottom-4 opacity-5 group-hover:opacity-10 transition-opacity">forum</span>
        </a>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-lg">
        @php
            $cards = [
                ['Total Leads', $stats['leads'], 'Total', 'primary'],
                ['Chat Aktif', $stats['chats'], 'Belum dibaca', 'secondary'],
                ['Postingan', $stats['posts'], 'Dibuat', 'tertiary'],
            ];
        @endphp
        @foreach ($cards as [$label, $value, $sub, $color])
            <div class="bg-white p-lg rounded-2xl card-shadow border border-outline-variant/30">
                <div class="flex items-center justify-between mb-md">
                    <span class="text-on-surface-variant text-label-md uppercase tracking-wider">{{ $label }}</span>
                    <div class="h-2 w-2 rounded-full bg-{{ $color }}"></div>
                </div>
                <div class="flex items-baseline gap-2">
                    <span class="text-headline-lg font-bold">{{ $value }}</span>
                    <span class="text-on-surface-variant text-body-sm">{{ $sub }}</span>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Activity + chart --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-lg">
        <div class="lg:col-span-2 bg-white rounded-2xl card-shadow border border-outline-variant/30 overflow-hidden">
            <div class="px-lg py-md border-b border-outline-variant/30 flex items-center justify-between">
                <h2 class="text-title-lg font-semibold">Aktivitas Terkini</h2>
                <a href="{{ route('inbox') }}" class="text-primary text-label-md font-semibold hover:underline">Lihat Semua</a>
            </div>
            <div class="divide-y divide-outline-variant/20">
                @forelse ($activities as $a)
                    <a href="{{ route('inbox.show', $a->id) }}" class="p-lg flex items-center gap-md hover:bg-surface-container-low transition-colors">
                        <div class="h-10 w-10 rounded-full bg-primary/10 flex items-center justify-center text-primary"><span class="material-symbols-outlined">person</span></div>
                        <div class="flex-1 min-w-0">
                            <p class="text-body-md truncate"><strong>{{ $a->contact->name ?? $a->contact->phone }}</strong> — {{ \Illuminate\Support\Str::limit(optional($a->latestMessage)->body, 40) ?: '—' }}</p>
                            <p class="text-body-sm text-on-surface-variant">{{ optional($a->last_message_at)->diffForHumans() }}</p>
                        </div>
                        <span class="bg-surface-variant text-on-surface-variant px-3 py-1 rounded-full text-xs font-bold capitalize">{{ $a->stage }}</span>
                    </a>
                @empty
                    <div class="p-lg text-center text-on-surface-variant">
                        <span class="material-symbols-outlined text-4xl text-outline-variant">inbox</span>
                        <p class="text-body-sm mt-2">Belum ada aktivitas. Pesan WhatsApp masuk akan muncul di sini.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-2xl card-shadow border border-outline-variant/30 p-lg flex flex-col justify-between">
            <div>
                <h2 class="text-title-lg font-semibold mb-xs">Pertumbuhan Lead</h2>
                <p class="text-body-sm text-on-surface-variant mb-xl">7 hari terakhir</p>
                <div class="flex items-end gap-2 h-40 w-full mb-lg">
                    @foreach ($series as $i => $d)
                        <div class="flex-1 rounded-t-lg {{ $i === count($series) - 1 ? 'bg-primary' : 'bg-primary/20' }}"
                             style="height: {{ max(6, (int) round($d['count'] / $seriesMax * 100)) }}%" title="{{ $d['count'] }} lead"></div>
                    @endforeach
                </div>
                <div class="flex justify-between text-[10px] text-on-surface-variant font-bold uppercase">
                    @foreach ($series as $i => $d)
                        <span class="{{ $i === count($series) - 1 ? 'text-primary' : '' }}">{{ $d['label'] }}</span>
                    @endforeach
                </div>
            </div>
            <div class="mt-xl pt-lg border-t border-outline-variant/30">
                <span class="text-body-sm text-on-surface-variant">Lead minggu ini</span>
                <div class="text-headline-md font-bold">{{ $weekLeads }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
